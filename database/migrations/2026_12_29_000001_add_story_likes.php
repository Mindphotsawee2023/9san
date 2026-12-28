<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Likes for stories: a count on the story and one row per visitor (an anonymous cookie id, stored hashed). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->unsignedInteger('like_count')->default(0);
        });

        Schema::create('story_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('story_id')->constrained()->cascadeOnDelete();
            $table->char('visitor', 64);
            $table->timestamp('created_at')->nullable();
            $table->unique(['story_id', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_likes');
        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn('like_count');
        });
    }
};
