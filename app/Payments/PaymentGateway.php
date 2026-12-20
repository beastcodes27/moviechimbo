<?php

namespace App\Payments;

use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Implement this to plug in a real provider (Stripe, PayPal, M-Pesa, Flutterwave...).
 * Register it in config/shop.php and set PAYMENT_GATEWAY in .env.
 */
interface PaymentGateway
{
    /** Short identifier stored on the order, e.g. "stripe". */
    public function name(): string;

    /**
     * Start payment for a pending order.
     * Return PaymentResult::paid() when settled immediately,
     * PaymentResult::redirect($url) for hosted checkout pages, or
     * PaymentResult::failed($message).
     */
    public function charge(Order $order, Request $request): PaymentResult;
}
