<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->decimal('rating', 3, 1)->nullable()->after('age_rating'); // 0.0 – 10.0
            $table->string('country', 3)->nullable()->after('rating');        // e.g. US, TZ, NG
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn(['rating', 'country']);
        });
    }
};
