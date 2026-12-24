<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * FimiPay Merchant API v1 (https://docs.fimipay.com/docs).
 *
 * One base URL for test and live: the secret key's prefix picks the environment
 * (sk_test_ = simulated, sk_live_ = real money). We send our order reference as order_id,
 * so status checks and webhooks are keyed by it.
 *
 * - TZS mobile money: USSD push, no redirect. Card / bank: hosted page at payment_gateway_url.
 * - Paid only on COMPLETED (or legacy SUCCESS). CANCELLED/FAILED can still turn COMPLETED later
 *   (late payment), which Order::applyPaymentResult() honours.
 * - Webhooks: X-Fimipay-Signature = HMAC-SHA256 of the raw body with the webhook secret.
 */
class FimiPayGateway extends Gateway
{
    private const BASE_URL = 'https://fimipay.com/api/v1';

    public function name(): string
    {
        return 'fimipay';
    }

    public function label(): string
    {
        return 'FimiPay';
    }

    public function description(): string
    {
        return 'M-Pesa, Airtel Money, Mixx by Yas, HaloPesa by USSD push, plus optional cards and bank. Test keys (sk_test_) simulate payments.';
    }

    public function settingsFields(): array
    {
        return [
            'secret_key' => ['label' => 'Secret key', 'type' => 'secret', 'required' => true, 'help' => 'sk_test_… for testing, sk_live_… for real payments. Dashboard → Settings → API keys.'],
            'webhook_secret' => ['label' => 'Webhook secret', 'type' => 'secret', 'required' => true, 'help' => 'Dashboard → Settings → Webhooks → Generate secret.'],
            'card_enabled' => ['label' => 'Offer card payments', 'type' => 'checkbox'],
            'bank_enabled' => ['label' => 'Offer bank payments', 'type' => 'checkbox'],
            'test_outcome' => ['label' => 'Test mode outcome', 'type' => 'select', 'options' => ['success' => 'Succeed', 'pending' => 'Stay pending', 'failed' => 'Fail'],
                'help' => 'Only used with an sk_test_ key: how simulated payments end.'],
        ];
    }

    public function isTestMode(): bool
    {
        return str_starts_with((string) $this->setting('secret_key'), 'sk_test_');
    }

    public function checkoutNotice(): ?string
    {
        return $this->isTestMode() ? 'Test mode: payments are simulated and no money is taken.' : null;
    }

    public function checkoutView(): ?string
    {
        return 'checkout.gateways.mobile-money';
    }

    public function checkoutMethods(): array
    {
        return ['mobile' => ['Mobile money', 'M-Pesa · Airtel · Mixx · HaloPesa']]
            + ($this->setting('card_enabled') ? ['card' => ['Card', 'Visa · Mastercard']] : [])
            + ($this->setting('bank_enabled') ? ['bank' => ['Bank', 'Instant bank transfer']] : []);
    }

    public function checkoutRules(): array
    {
        return $this->phoneAndMethodRules();
    }

    public function charge(Order $order, Request $request): PaymentResult
    {
        $method = array_key_exists($request->input('method'), $this->checkoutMethods()) ? $request->input('method') : 'mobile';
        $hosted = $method !== 'mobile';
        $user = $order->user;

        $payload = [
            'order_id' => $order->reference,
            'buyer_phone' => self::tanzanianPhone($request->input('phone')),
            'buyer_name' => $this->latinName($user->name),
            'buyer_email' => $user->email,
            'amount' => $this->amount($order),
            'currency' => $order->currency,
            'payment_method' => $method,
        ];
        if ($hosted) {
            $payload['redirect_url'] = route('orders.show', $order);
        }
        if ($this->isTestMode()) {
            $payload['test_outcome'] = $this->setting('test_outcome', 'success');
        }

        $response = $this->post('/payment/create_order', $payload);
        if ($response instanceof PaymentResult) {
            return $response;
        }

        $data = $response['data'] ?? [];
        if (($response['status'] ?? null) !== 'success') {
            // Refusals (e.g. insufficient_balance) carry a message meant for the customer.
            return PaymentResult::failed($response['message'] ?? 'The payment could not be started. Please try again.');
        }

        $id = $data['order_id'] ?? $order->reference;

        if (in_array($data['payment_status'] ?? null, ['COMPLETED', 'SUCCESS'], true)) {
            return PaymentResult::paid($data['transid'] ?? $id, $id); // e.g. simulated instant success
        }

        if (! empty($data['payment_gateway_url'])) {
            return PaymentResult::pending($id, null, $data['payment_gateway_url']);
        }

        if ($hosted) {
            return PaymentResult::failed('The payment page could not be opened. Please try again.');
        }

        return PaymentResult::pending($id, 'We sent a payment prompt to '.$payload['buyer_phone'].'. Enter your mobile money PIN to approve it.');
    }

    public function status(Order $order): ?PaymentResult
    {
        if (! $order->gateway_order_id) {
            return null;
        }

        $response = $this->post('/payment/order_status', ['order_id' => $order->gateway_order_id], $httpStatus);
        if ($response instanceof PaymentResult) {
            return null; // unreachable right now; try again later
        }

        // 404 not_created: create_order refused it, so no payment will ever start.
        if ($httpStatus === 404 && (($response['reason'] ?? null) === 'not_created' || ($response['reason']['code'] ?? null) === 'not_created')) {
            return PaymentResult::failed($response['message'] ?? 'The payment was not started.');
        }

        if (($response['status'] ?? null) !== 'success') {
            return null;
        }

        $data = $response['data'] ?? [];

        return $this->toResult($data['payment_status'] ?? null, $data, $order->gateway_order_id, $order);
    }

    public function parseWebhook(Request $request): ?array
    {
        $secret = (string) $this->setting('webhook_secret');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if ($secret === '' || ! hash_equals($expected, (string) $request->header('X-Fimipay-Signature'))) {
            return null;
        }

        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');
        if (! str_starts_with($event, 'payment.') || empty($payload['order_id'])) {
            return null; // webhook.test, payouts, unknown events: nothing to do
        }

        // v4 sends payment_status; legacy v3 sends status.
        $status = $event === 'payment.success' ? 'COMPLETED' : ($payload['payment_status'] ?? $payload['status'] ?? null);

        return [
            'gateway_order_id' => $payload['order_id'],
            'amount' => $payload['amount'] ?? null,
            'result' => $this->toResult($status, $payload, $payload['order_id']),
        ];
    }

    public function amountCovers(Order $order, int|float|string|null $amount): bool
    {
        return $amount === null || (float) $amount >= $this->amount($order);
    }

    /** Orders store minor units; FimiPay takes whole amounts. */
    public function amount(Order $order): int|float
    {
        $amount = $order->total_cents / 100;

        return $order->currency === 'TZS' ? (int) round($amount) : $amount;
    }

    /** COMPLETED / SUCCESS -> paid; CANCELLED / FAILED -> failed (with FimiPay's customer-facing reason); else pending. */
    private function toResult(?string $status, array $data, string $id, ?Order $order = null): PaymentResult
    {
        $paid = in_array($status, ['COMPLETED', 'SUCCESS'], true);

        if ($paid && $order && ! $this->amountCovers($order, $data['amount'] ?? null)) {
            Log::warning('FimiPay paid less than the order total', ['order' => $order->reference, 'amount' => $data['amount'] ?? null]);

            return PaymentResult::failed('The amount paid did not match the order total.');
        }

        if ($paid) {
            return PaymentResult::paid($data['transid'] ?? $data['receipt'] ?? $id, $id);
        }

        if (in_array($status, ['CANCELLED', 'FAILED'], true)) {
            return PaymentResult::failed($data['reason']['message'] ?? ($status === 'CANCELLED' ? 'The payment was not confirmed in time.' : 'The payment did not go through.'));
        }

        return PaymentResult::pending($id);
    }

    /** TZ mobile rails can reject emoji and other non-Latin names. */
    private function latinName(string $name): string
    {
        $clean = trim(preg_replace('/\s+/', ' ', preg_replace('/[^\p{Latin}\s\'.-]/u', '', $name)));

        return mb_substr($clean !== '' ? $clean : 'Customer', 0, 120);
    }

    /** @return array<string, mixed>|PaymentResult decoded JSON, or a failed result if FimiPay can't be reached */
    private function post(string $path, array $payload, ?int &$httpStatus = null): array|PaymentResult
    {
        try {
            $response = Http::acceptJson()->asJson()->timeout(30)
                ->withToken((string) $this->setting('secret_key'))
                ->post(self::BASE_URL.$path, $payload);
        } catch (ConnectionException $e) {
            Log::error('FimiPay unreachable', ['path' => $path, 'error' => $e->getMessage()]);

            return PaymentResult::failed("We couldn't reach the payment provider. Please try again in a moment.");
        }

        $httpStatus = $response->status();
        if ($response->failed()) {
            $json = $response->json() ?? [];
            Log::warning('FimiPay error', ['path' => $path, 'status' => $httpStatus, 'error' => $json['error'] ?? null, 'message' => $json['message'] ?? null]);
        }

        return $response->json() ?? ['status' => 'error', 'message' => 'Unexpected response from the payment provider.'];
    }
}
