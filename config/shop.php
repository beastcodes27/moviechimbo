<?php

return [
    'name' => env('SHOP_NAME', 'MovieChimbo'),

    // ISO 4217 code shown on prices and stored on orders.
    'currency' => env('SHOP_CURRENCY', 'TZS'),

    // Which App\Payments gateway handles checkout. See config below.
    'gateway' => env('PAYMENT_GATEWAY', 'demo'),

    'gateways' => [
        'demo' => App\Payments\DemoGateway::class,
    ],
];
