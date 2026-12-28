<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Payments\GatewayManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        return view('orders.index', [
            'orders' => $request->user()->orders()->with(['items', 'subscriptionPackage'])->withCount('items')->latest()->paginate(15),
        ]);
    }

    public function show(Request $request, Order $order, GatewayManager $gateways)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $this->refreshPending($order, $gateways);

        return view('orders.show', ['order' => $order->load('items.movie', 'subscriptionPackage', 'subscription')]);
    }

    /** Polled by the order page while a payment is pending. */
    public function status(Request $request, Order $order, GatewayManager $gateways)
    {
        abort_unless($order->user_id === $request->user()->id, 404);

        $this->refreshPending($order, $gateways);

        return response()->json(['status' => $order->status]);
    }

    /**
     * Ask the order's gateway how a pending payment is going (at most every 5 seconds per order),
     * so customers aren't stuck if a webhook is slow. Recently failed orders are re-checked too,
     * because some providers (FimiPay) can still complete a cancelled payment.
     */
    private function refreshPending(Order $order, GatewayManager $gateways): void
    {
        $recentlyFailed = $order->status === Order::FAILED && $order->updated_at->gt(now()->subHours(2));
        if (($order->isPending() || $recentlyFailed) && $order->gateway_order_id && Cache::add("order-status:{$order->id}", true, 5)) {
            try {
                $result = $gateways->make($order->payment_gateway)->status($order);
            } catch (\InvalidArgumentException) {
                $result = null; // gateway no longer installed
            }
            if ($result) {
                $order->applyPaymentResult($result);
            }
        }
    }
}
