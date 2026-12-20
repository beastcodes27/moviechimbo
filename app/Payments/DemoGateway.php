<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Fake gateway for development. Approves every payment except when the
 * card number ends in 0002, which lets you test the failure path.
 * Never handles real card data: swap it out before going live.
 */
class DemoGateway implements PaymentGateway
{
    public function name(): string
    {
        return 'demo';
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
