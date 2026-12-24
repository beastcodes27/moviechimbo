<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Admin-chosen settings for one payment gateway (see App\Payments\GatewayManager). */
#[Fillable(['key', 'is_active', 'credentials'])]
class PaymentGatewayConfig extends Model
{
    protected $table = 'payment_gateways';

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'credentials' => 'encrypted:array'];
    }
}
