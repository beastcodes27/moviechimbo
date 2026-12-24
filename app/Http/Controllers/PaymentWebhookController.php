<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\GatewayManager;
use App\Payments\PaymentResult;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Receives provider callbacks at /payments/webhook/{gateway}. Excluded from CSRF; authenticity is checked by the gateway. */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, GatewayManager $gateways)
    {
        abort_unless(array_key_exists($gateway, config('shop.gateways')), 404);
        $driver = $gateways->make($gateway);

        $event = $driver->parseWebhook($request);
        if (! $event) {
            Log::warning('Rejected payment webhook', ['gateway' => $gateway, 'ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 401);
        }

        $order = Order::where('payment_gateway', $gateway)->where('gateway_order_id', $event['gateway_order_id'])->first();
        if (! $order) {
            return response()->json(['message' => 'Unknown order.'], 404);
        }

        $result = $event['result'];
        if ($result->status === PaymentResult::PAID && ! $driver->amountCovers($order, $event['amount'] ?? null)) {
            Log::warning('Webhook amount below order total', ['order' => $order->reference, 'amount' => $event['amount'] ?? null]);
            $result = PaymentResult::failed('Amount mismatch.');
        }

        $order->applyPaymentResult($result);

        return response()->json(['message' => 'OK', 'status' => $order->fresh()->status]);
    }
}
