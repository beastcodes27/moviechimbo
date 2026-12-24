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
