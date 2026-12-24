<?php

namespace App\Payments;

use App\Models\PaymentGatewayConfig;
use Illuminate\Support\Facades\Schema;

/** Builds gateways with their saved settings and knows which one the admin turned on. */
class GatewayManager
{
    /** @return array<string, PaymentGateway> keyed by gateway name, in config order */
    public function all(): array
    {
        return collect(array_keys(config('shop.gateways')))
            ->mapWithKeys(fn ($key) => [$key => $this->make($key)])
            ->all();
    }

    public function make(string $key): PaymentGateway
    {
        $class = config("shop.gateways.{$key}") ?? throw new \InvalidArgumentException("Unknown payment gateway [{$key}].");

        $saved = $this->config($key)?->credentials ?? [];
        // .env values fill any setting the admin left empty, e.g. SONICPESA_API_KEY.
        $env = array_filter(config("services.{$key}", []), fn ($v) => $v !== null && $v !== '');

        return new $class(array_merge($env, array_filter($saved, fn ($v) => $v !== null && $v !== '')));
    }

    /** The gateway customers pay with: the admin's choice, else PAYMENT_GATEWAY from .env. */
    public function active(): PaymentGateway
    {
        return $this->make($this->activeKey());
    }

    public function activeKey(): string
    {
        $key = Schema::hasTable('payment_gateways')
            ? PaymentGatewayConfig::where('is_active', true)->value('key')
            : null;

        return $key && config("shop.gateways.{$key}") ? $key : config('shop.gateway');
    }

    public function config(string $key): ?PaymentGatewayConfig
    {
        return PaymentGatewayConfig::firstWhere('key', $key);
    }
}
