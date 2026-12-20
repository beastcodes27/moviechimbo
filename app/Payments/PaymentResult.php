<?php

namespace App\Payments;

final class PaymentResult
{
    private function __construct(
        public readonly string $status,
        public readonly ?string $reference = null,
        public readonly ?string $redirectUrl = null,
        public readonly ?string $message = null,
    ) {}

    public static function paid(string $reference): self
    {
        return new self('paid', reference: $reference);
    }

    public static function redirect(string $url, ?string $reference = null): self
    {
        return new self('redirect', reference: $reference, redirectUrl: $url);
    }

    public static function failed(string $message): self
    {
        return new self('failed', message: $message);
    }
}
