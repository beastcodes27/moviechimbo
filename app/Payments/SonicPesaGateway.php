<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SonicPesa Gateway API (https://sonicpesa.com/docs).
 *
 * Every call posts JSON to /api/v1/gateway/<operation> with:
 *   Authorization: Key <API key>
 *   Siliconie-Container: <Business ID>
 *
 * Mobile money: gateway.payment.collect sends a USSD push.
 * Card: gateway.payment.collect with method=card returns next_url (hosted checkout).
 * Status: gateway.payment.check by our order reference.
 * Callbacks: payment.succeeded / payment.failed, signed with X-Siliconie-Signature:
 *   t=<unix>,v1=HMAC-SHA256(secret, "<t>.<raw body>"), timestamp within 5 minutes.
 */
class SonicPesaGateway extends Gateway
{
    private const BASE_URL = 'https://api.sonicpesa.com/api/v1/gateway';

    private const CALLBACK_TOLERANCE_SECONDS = 300;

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
            'api_key' => ['label' => 'API key', 'type' => 'secret', 'required' => true, 'help' => 'SonicPesa app → Developers → New key. Shown once, keep it on your server.'],
            'business_id' => ['label' => 'Business ID', 'type' => 'text', 'required' => true, 'help' => 'SonicPesa app → Developers → Business ID. Sent with every API call.'],
            'webhook_secret' => ['label' => 'Webhook signing secret', 'type' => 'secret', 'required' => true, 'help' => 'SonicPesa app → Webhooks → signing secret. Used to verify X-Siliconie-Signature.'],
            'card_enabled' => ['label' => 'Offer card payments (Visa/Mastercard)', 'type' => 'checkbox'],
        ];
    }

    public function cardEnabled(): bool
    {
        return (bool) $this->setting('card_enabled', false);
    }

    public function checkoutView(): ?string
    {
        return 'checkout.gateways.mobile-money';
    }

    public function checkoutMethods(): array
    {
        return ['mobile_money' => ['Mobile money', 'M-Pesa · Tigo · Airtel · Halopesa']]
            + ($this->cardEnabled() ? ['card' => ['Card', 'Visa · Mastercard']] : []);
    }

    public function checkoutRules(): array
    {
        return $this->phoneAndMethodRules();
    }

    public function charge(Order $order, Request $request): PaymentResult
    {
        $card = $request->input('method') === 'card' && $this->cardEnabled();
        $phone = self::tanzanianPhone((string) $request->input('phone'));
        $user = $order->user;

        $payload = [
            'reference' => $order->reference,
            'amount' => $this->amount($order),
            'currency' => $order->currency,
            'description' => 'MovieChimbo order '.$order->reference,
        ];

        if ($card) {
            $payload += [
                'method' => 'card',
                'email' => $user->email,
                'phone' => $phone,
                'payer' => ['name' => $user->name],
                'return_url' => route('orders.show', $order),
            ];
        } else {
            $payload['phone'] = $phone;
        }

        $response = $this->post('gateway.payment.collect', $payload);
        if ($response instanceof PaymentResult) {
            return $response;
        }

        if ($error = $this->errorMessage($response)) {
            return PaymentResult::failed($error);
        }

        $data = $response['data'] ?? [];
        if (! is_array($data) || empty($data['status'])) {
            return PaymentResult::failed('Unexpected response from the payment provider.');
        }

        if (in_array($data['status'], ['succeeded', 'failed', 'expired'], true)) {
            return $this->toResult($data['status'], $data, $order);
        }

        if ($card) {
            return empty($data['next_url'])
                ? PaymentResult::failed('The card checkout could not be opened. Please try again.')
                : PaymentResult::pending($order->reference, null, $data['next_url']);
        }

        return PaymentResult::pending($order->reference, 'We sent a payment prompt to '.$phone.'. Enter your mobile money PIN to approve it.');
    }

    public function status(Order $order): ?PaymentResult
    {
        if (! $order->reference) {
            return null;
        }

        $response = $this->post('gateway.payment.check', ['reference' => $order->reference]);
        if ($response instanceof PaymentResult || $this->errorMessage($response)) {
            return null; // unknown right now; try again later
        }

        $data = $response['data'] ?? [];
        if (! is_array($data) || empty($data['status'])) {
            return null;
        }

        return $this->toResult($data['status'], $data, $order);
    }

    public function parseWebhook(Request $request): ?array
    {
        if (! $this->validSignature($request)) {
            return null;
        }

        $payload = $request->json()->all();
        $event = (string) ($payload['event'] ?? '');
        $transaction = $payload['transaction'] ?? null;

        if (! in_array($event, ['payment.succeeded', 'payment.failed'], true)
            || ! is_array($transaction)
            || empty($transaction['reference'])
            || empty($transaction['status'])) {
            return null;
        }

        return [
            'gateway_order_id' => $transaction['reference'],
            'amount' => $transaction['amount'] ?? null,
            'result' => $this->toResult($transaction['status'], $transaction),
        ];
    }

    /** Verify X-Siliconie-Signature: t=<unix>,v1=HMAC-SHA256(secret, "<t>.<raw body>"). */
    private function validSignature(Request $request): bool
    {
        $secret = (string) $this->setting('webhook_secret');
        $header = (string) $request->header('X-Siliconie-Signature');
        if ($secret === '' || $header === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);
            if ($key !== null && $value !== null) {
                $parts[trim($key)] = trim($value);
            }
        }

        $timestamp = $parts['t'] ?? '';
        $signature = $parts['v1'] ?? '';
        if (! ctype_digit($timestamp) || abs(time() - (int) $timestamp) >= self::CALLBACK_TOLERANCE_SECONDS || $signature === '') {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret);

        return hash_equals($expected, $signature);
    }

    /** pending/sent -> waiting; succeeded -> paid; failed/expired -> failed. */
    private function toResult(string $status, array $data, ?Order $order = null): PaymentResult
    {
        if ($status === 'succeeded') {
            if ($order && ! $this->amountCovers($order, $data['amount'] ?? null)) {
                Log::warning('SonicPesa paid less than the order total', ['order' => $order->reference, 'amount' => $data['amount'] ?? null]);

                return PaymentResult::failed('The amount paid did not match the order total.');
            }

            return PaymentResult::paid(
                $data['payment'] ?? $data['id'] ?? $order?->reference,
                $order?->reference ?? ($data['reference'] ?? null),
            );
        }

        if (in_array($status, ['failed', 'expired'], true)) {
            return PaymentResult::failed(
                ($data['detail'] ?? '') ?: ($status === 'expired' ? 'The payment expired.' : 'The payment did not go through.'),
            );
        }

        return PaymentResult::pending($order?->reference ?? ($data['reference'] ?? null));
    }

    public function amountCovers(Order $order, int|float|string|null $amount): bool
    {
        return $amount !== null && (float) $amount >= (float) $this->amount($order);
    }

    /** Orders store minor units; SonicPesa takes shillings as text. */
    public function amount(Order $order): string
    {
        $amount = $order->total_cents / 100;

        return $order->currency === 'TZS'
            ? (string) (int) round($amount)
            : number_format($amount, 2, '.', '');
    }

    /** @return array<string, mixed>|PaymentResult decoded JSON, or a failed result if SonicPesa can't be reached */
    private function post(string $operation, array $payload): array|PaymentResult
    {
        try {
            $response = $this->http()->post(self::BASE_URL.'/'.$operation, $payload);
        } catch (ConnectionException $e) {
            Log::error('SonicPesa unreachable', ['operation' => $operation, 'error' => $e->getMessage()]);

            return PaymentResult::failed("We couldn't reach the payment provider. Please try again in a moment.");
        }

        if ($response->failed()) {
            Log::warning('SonicPesa error', ['operation' => $operation, 'status' => $response->status(), 'body' => $response->json() ?? $response->body()]);
        }

        return $response->json() ?? ['error' => ['message' => 'Unexpected response from the payment provider.']];
    }

    private function errorMessage(array $response): ?string
    {
        $error = $response['error'] ?? null;
        if (is_array($error)) {
            return $error['message'] ?? 'The payment could not be started. Please try again.';
        }

        if (($response['status'] ?? null) === 'error') {
            return $response['message'] ?? 'The payment could not be started. Please try again.';
        }

        return null;
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->asJson()->timeout(30)->withHeaders([
            'Authorization' => 'Key '.$this->setting('api_key'),
            'Siliconie-Container' => (string) $this->setting('business_id'),
        ]);
    }
}
