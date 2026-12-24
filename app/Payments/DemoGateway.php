<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Fake gateway for development. Approves every payment except when the
 * card number ends in 0002, which lets you test the failure path.
 * Never handles real card data: switch to a real gateway before going live.
 */
class DemoGateway extends Gateway
{
    public function name(): string
    {
        return 'demo';
    }

    public function label(): string
    {
        return 'Demo (no real money)';
    }

    public function description(): string
    {
        return 'Approves every test card except ones ending in 0002. For development only.';
    }

    public function checkoutView(): ?string
    {
        return 'checkout.gateways.demo';
    }

    public function checkoutRules(): array
    {
        return [
            'card_name' => ['required', 'string', 'max:100'],
            'card_number' => ['required', 'string', 'regex:/^[\d\s]{12,23}$/'],
        ];
    }

    public function charge(Order $order, Request $request): PaymentResult
    {
        $card = preg_replace('/\D/', '', (string) $request->input('card_number'));

        if (str_ends_with($card, '0002')) {
            return PaymentResult::failed('Your card was declined (demo decline card).');
        }

        return PaymentResult::paid('demo_'.Str::lower(Str::random(16)));
    }
}
