<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Admin-managed gateway settings. Exactly one row may be active; credentials are encrypted.
        Schema::create('payment_gateways', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();          // matches config('shop.gateways') keys
            $table->boolean('is_active')->default(false);
            $table->text('credentials')->nullable();  // encrypted JSON
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            // The provider's own id for the payment (e.g. SonicPesa "sp_..."), used for status checks and webhooks.
            $table->string('gateway_order_id')->nullable()->after('payment_gateway')->index();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('gateway_order_id');
        });
        Schema::dropIfExists('payment_gateways');
    }
};
