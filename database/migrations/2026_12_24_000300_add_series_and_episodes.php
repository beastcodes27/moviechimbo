<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('movies', function (Blueprint $table) {
            $table->string('type', 10)->default('movie')->after('slug')->index(); // movie | series
        });

        // A series is bought as a whole; each episode has its own uploaded file or link.
        Schema::create('episodes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('movie_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('season')->default(1);
            $table->unsignedSmallInteger('number');
            $table->string('title')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('video_path')->nullable();       // private disk
            $table->string('video_url', 2048)->nullable();  // YouTube, Vimeo, Drive or direct file
            $table->timestamps();

            $table->unique(['movie_id', 'season', 'number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('episodes');
        Schema::table('movies', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
