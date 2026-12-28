<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            // Popularity now that titles aren't sold one by one: counted when a viewer opens the player.
            $table->unsignedInteger('views_count')->default(0)->after('rating')->index();
            // Single-title sales are gone; new titles don't need a price.
            $table->unsignedInteger('price_cents')->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn('views_count');
        });
    }
};
