<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Money taken out of the store's takings. Available balance = paid orders - withdrawals.
        Schema::create('withdrawals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // admin who recorded it
            $table->unsignedBigInteger('amount_cents');
            $table->string('currency', 3);
            $table->string('method')->nullable();     // e.g. M-Pesa, Bank transfer
            $table->string('reference')->nullable();  // transaction id from the bank / mobile money
            $table->string('note')->nullable();
            $table->timestamp('withdrawn_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withdrawals');
    }
};
