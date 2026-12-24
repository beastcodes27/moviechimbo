<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SonicPesa (https://sonicpesa.com/docs), API v1.
 *
 * Mobile money: POST /payment/create_order sends a USSD push; the customer approves with their PIN.
 * Card: POST /payment/create_card_order returns a hosted payment_url.
 * The result arrives by webhook (X-SonicPesa-Signature = HMAC-SHA256 of the raw body with the API secret)
 * and can also be polled with POST /payment/order_status.
 */
class SonicPesaGateway extends Gateway
{
    private const BASE_URL = 'https://api.sonicpesa.com/api/v1';

    public function name(): string
    {
        return 'sonicpesa';
    }

    public function label(): string
    {
        return 'SonicPesa';
    }

    public function description(): string
    {
        return 'Mobile money (M-Pesa, Tigo Pesa, Airtel Money, Halopesa) by USSD push, plus optional Visa/Mastercard.';
    }

    public function settingsFields(): array
    {
        return [
            'api_key' => ['label' => 'API key', 'type' => 'text', 'required' => true, 'help' => 'Merchant dashboard → API Settings.'],
            'api_secret' => ['label' => 'API secret', 'type' => 'secret', 'required' => true, 'help' => 'Also used to verify webhook signatures.'],
            'card_enabled' => ['label' => 'Offer card payments (Visa/Mastercard)', 'type' => 'checkbox'],
        ];
    }

    public function cardEnabled(): bool
    {
        return (bool) $this->setting('card_enabled', false);
    }

    public function checkoutView(): ?string
    {
        return 'checkout.gateways.sonicpesa';
    }

    public function checkoutRules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\s*(?:\+?255|0)?\s*[67](?:\s*\d){8}\s*$/'],
            'method' => ['nullable', 'in:mobile_money,card'],
        ];
    }

    /** 0712 345 678 / +255712345678 / 712345678 -> 255712345678 */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone);

        return '255'.substr($digits, -9);
    }

    public function charge(Order $order, Request $request): PaymentResult
    {
        $card = $request->input('method') === 'card' && $this->cardEnabled();
        $user = $order->user;

        $payload = [
            'buyer_email' => $user->email,
            'buyer_name' => $user->name,
            'buyer_phone' => self::normalizePhone($request->input('phone')),
            'amount' => $this->amount($order),
            'currency' => $order->currency,
        ];
        if ($card) {
            $payload += ['redirect_url' => route('orders.show', $order), 'billing_country' => 'TZ'];
        }

        $response = $this->post($card ? '/payment/create_card_order' : '/payment/create_order', $payload);
        if ($response instanceof PaymentResult) {
            return $response;
        }

        $data = $response['data'] ?? [];
        if (($response['status'] ?? null) !== 'success' || empty($data['order_id'])) {
            return PaymentResult::failed($response['message'] ?? 'The payment could not be started. Please try again.');
        }

        if ($card) {
            return empty($data['payment_url'])
                ? PaymentResult::failed('The card checkout could not be opened. Please try again.')
                : PaymentResult::pending($data['order_id'], null, $data['payment_url']);
        }

        return PaymentResult::pending($data['order_id'], 'We sent a payment prompt to '.$payload['buyer_phone'].'. Enter your mobile money PIN to approve it.');
    }

    public function status(Order $order): ?PaymentResult
    {
        if (! $order->gateway_order_id) {
            return null;
        }

        $response = $this->post('/payment/order_status', ['order_id' => $order->gateway_order_id]);
        if ($response instanceof PaymentResult || ($response['status'] ?? null) !== 'success') {
            return null; // unknown right now; try again later
        }

        $data = $response['data'] ?? [];

        return $this->toResult($data['payment_status'] ?? null, $data['transid'] ?? null, $order->gateway_order_id, $data['amount'] ?? null, $order);
    }

    public function parseWebhook(Request $request): ?array
    {
        $secret = (string) $this->setting('api_secret');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);
        if ($secret === '' || ! hash_equals($expected, (string) $request->header('X-SonicPesa-Signature'))) {
            return null;
        }

        $payload = $request->json()->all();
        if (! str_starts_with((string) ($payload['event'] ?? ''), 'payment.') || empty($payload['order_id'])) {
            return null; // payout events etc. are not ours to handle here
        }

        return [
            'gateway_order_id' => $payload['order_id'],
            'amount' => $payload['amount'] ?? null,
            'result' => $this->toResult($payload['status'] ?? null, $payload['transid'] ?? null, $payload['order_id']),
        ];
    }

    /** SUCCESS / PENDING / CANCELLED / REJECTED -> our result. */
    private function toResult(?string $status, ?string $transid, string $gatewayOrderId, $amount = null, ?Order $order = null): PaymentResult
    {
        if ($status === 'SUCCESS' && $order && ! $this->amountCovers($order, $amount)) {
            Log::warning('SonicPesa paid less than the order total', ['order' => $order->reference, 'amount' => $amount]);

            return PaymentResult::failed('The amount paid did not match the order total.');
        }

        return match ($status) {
            'SUCCESS' => PaymentResult::paid($transid ?: $gatewayOrderId, $gatewayOrderId),
            'CANCELLED' => PaymentResult::failed('The payment was cancelled.'),
            'REJECTED' => PaymentResult::failed('The payment was declined.'),
            default => PaymentResult::pending($gatewayOrderId),
        };
    }

    public function amountCovers(Order $order, int|float|string|null $amount): bool
    {
        return $amount === null || (float) $amount >= $this->amount($order);
    }

    /** Orders store minor units; SonicPesa takes whole shillings. */
    public function amount(Order $order): int|float
    {
        $amount = $order->total_cents / 100;

        return $order->currency === 'TZS' ? (int) round($amount) : $amount;
    }

    /** @return array<string, mixed>|PaymentResult decoded JSON, or a failed result if SonicPesa can't be reached */
    private function post(string $path, array $payload): array|PaymentResult
    {
        try {
            $response = $this->http()->post(self::BASE_URL.$path, $payload);
        } catch (ConnectionException $e) {
            Log::error('SonicPesa unreachable', ['path' => $path, 'error' => $e->getMessage()]);

            return PaymentResult::failed("We couldn't reach the payment provider. Please try again in a moment.");
        }

        if ($response->failed()) {
            Log::warning('SonicPesa error', ['path' => $path, 'status' => $response->status(), 'body' => $response->json() ?? $response->body()]);
        }

        return $response->json() ?? ['status' => 'error', 'message' => 'Unexpected response from the payment provider.'];
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout(30)->withHeaders([
            'X-API-KEY' => (string) $this->setting('api_key'),
            'X-API-SECRET' => (string) $this->setting('api_secret'),
        ]);
    }
}
