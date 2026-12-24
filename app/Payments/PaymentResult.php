<?php

namespace App\Payments;

final class PaymentResult
{
    public const PAID = 'paid';
    public const PENDING = 'pending';
    public const FAILED = 'failed';

    private function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,       // provider transaction id once paid
        public readonly ?string $gatewayOrderId = null,  // provider's id for this payment attempt
        public readonly ?string $redirectUrl = null,     // hosted checkout page, if any
        public readonly ?string $message = null,
    ) {}

    /** Money is in: grant access now. */
    public static function paid(?string $reference, ?string $gatewayOrderId = null): self
    {
        return new self(self::PAID, reference: $reference, gatewayOrderId: $gatewayOrderId);
    }

    /** Waiting on the customer (USSD PIN prompt, or a hosted page when $redirectUrl is set). */
    public static function pending(?string $gatewayOrderId, ?string $message = null, ?string $redirectUrl = null): self
    {
        return new self(self::PENDING, gatewayOrderId: $gatewayOrderId, redirectUrl: $redirectUrl, message: $message);
    }

    /** Hosted checkout page, kept for gateways that only redirect. */
    public static function redirect(string $url, ?string $gatewayOrderId = null): self
    {
        return self::pending($gatewayOrderId, null, $url);
    }

    public static function failed(string $message): self
    {
        return new self(self::FAILED, message: $message);
    }
}
