<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            // Still image for the episode (fetched from Google Drive by catalog:import-drive), on the public disk.
            $table->string('thumbnail_path')->nullable()->after('video_url');
        });
    }

    public function down(): void
    {
        Schema::table('episodes', function (Blueprint $table) {
            $table->dropColumn('thumbnail_path');
        });
    }
};
