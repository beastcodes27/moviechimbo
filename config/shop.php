<?php

return [
    'name' => env('SHOP_NAME', 'MovieChimbo'),

    // ISO 4217 code shown on prices and stored on orders.
    'currency' => env('SHOP_CURRENCY', 'TZS'),

    // Gateway used until an admin turns one on under Admin → Payments.
    'gateway' => env('PAYMENT_GATEWAY', 'demo'),

    // Every gateway admins can choose from. Settings live in Admin → Payments,
    // with optional .env fallbacks in config/services.php.
    'gateways' => [
        'demo' => App\Payments\DemoGateway::class,
        'sonicpesa' => App\Payments\SonicPesaGateway::class,
        'fimipay' => App\Payments\FimiPayGateway::class,
    ],
];
