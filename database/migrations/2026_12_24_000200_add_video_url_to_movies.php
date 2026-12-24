<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            // Link alternative to an uploaded movie file (YouTube, Vimeo, Drive or a direct .mp4).
            $table->string('video_url', 2048)->nullable()->after('video_path');
            $table->string('trailer_url', 2048)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn('video_url');
            $table->string('trailer_url')->nullable()->change();
        });
    }
};
