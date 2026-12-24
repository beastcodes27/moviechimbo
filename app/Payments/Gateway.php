<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/** Defaults shared by every gateway; settings come from Admin → Payments (or .env fallbacks). */
abstract class Gateway implements PaymentGateway
{
    /** @param array<string, mixed> $settings */
    public function __construct(protected array $settings = []) {}

    public function description(): string
    {
        return '';
    }

    public function settingsFields(): array
    {
        return [];
    }

    public function setting(string $key, mixed $default = null): mixed
    {
        $value = $this->settings[$key] ?? null;

        return $value === null || $value === '' ? $default : $value;
    }

    public function isConfigured(): bool
    {
        foreach ($this->settingsFields() as $key => $field) {
            if (($field['required'] ?? false) && blank($this->setting($key))) {
                return false;
            }
        }

        return true;
    }

    public function checkoutView(): ?string
    {
        return null;
    }

    /**
     * Payment methods offered at checkout (shown as a choice when there is more than one).
     *
     * @return array<string, array{0: string, 1: string}> value => [title, subtitle]
     */
    public function checkoutMethods(): array
    {
        return [];
    }

    /** Shown above the checkout form, e.g. "Test mode". */
    public function checkoutNotice(): ?string
    {
        return null;
    }

    /** 0712 345 678 / +255712345678 / 712345678 -> 255712345678 */
    public static function tanzanianPhone(string $phone): string
    {
        return '255'.substr(preg_replace('/\D/', '', $phone), -9);
    }

    /** Checkout rules for a Tanzanian mobile number plus one of checkoutMethods(). */
    protected function phoneAndMethodRules(): array
    {
        return [
            'phone' => ['required', 'string', 'regex:/^\s*(?:\+?255|0)?\s*[67](?:\s*\d){8}\s*$/'],
            'method' => ['nullable', 'in:'.implode(',', array_keys($this->checkoutMethods()))],
        ];
    }

    public function checkoutRules(): array
    {
        return [];
    }

    public function status(Order $order): ?PaymentResult
    {
        return null;
    }

    /** Whether a provider-reported amount covers the order. Override when the provider reports amounts. */
    public function amountCovers(Order $order, int|float|string|null $amount): bool
    {
        return true;
    }

    public function parseWebhook(Request $request): ?array
    {
        return null;
    }
}
