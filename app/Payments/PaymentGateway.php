<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * One payment provider. To add one: extend Gateway, register it in config/shop.php,
 * and an admin can configure and activate it under Admin → Payments.
 */
interface PaymentGateway
{
    /** Short identifier stored on orders, e.g. "sonicpesa". */
    public function name(): string;

    /** Shown to admins, e.g. "SonicPesa". */
    public function label(): string;

    public function description(): string;

    /**
     * Settings the admin fills in.
     *
     * @return array<string, array{label: string, type: 'text'|'secret'|'checkbox'|'select', options?: array<string, string>, help?: string, required?: bool}>
     */
    public function settingsFields(): array;

    /** True once every required setting has a value. */
    public function isConfigured(): bool;

    /** Blade partial with the gateway's checkout inputs, or null for none. */
    public function checkoutView(): ?string;

    /** @return array<string, array{0: string, 1: string}> payment methods offered at checkout */
    public function checkoutMethods(): array;

    /** Note shown above the checkout form (e.g. test mode), or null. */
    public function checkoutNotice(): ?string;

    /** Validation rules for those checkout inputs. */
    public function checkoutRules(): array;

    /** Start payment for a pending order. */
    public function charge(Order $order, Request $request): PaymentResult;

    /** Ask the provider how a pending payment is going. Null when the gateway can't tell. */
    public function status(Order $order): ?PaymentResult;

    public function amountCovers(Order $order, int|float|string|null $amount): bool;

    /**
     * Read a provider callback. Return null when it isn't authentic.
     *
     * @return array{gateway_order_id: string, result: PaymentResult, amount?: int|float|null}|null
     */
    public function parseWebhook(Request $request): ?array;
}
