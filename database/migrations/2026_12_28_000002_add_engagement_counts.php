<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reader, share and like counts for stories and courses, and open/download counts for course documents. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('share_count')->default(0);
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('share_count')->default(0);
            $table->unsignedInteger('like_count')->default(0);
        });

        Schema::table('course_documents', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0);
            $table->unsignedInteger('download_count')->default(0);
        });

        // One like per visitor (an anonymous cookie id, stored hashed).
        Schema::create('course_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->char('visitor', 64);
            $table->timestamp('created_at')->nullable();
            $table->unique(['course_id', 'visitor']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_likes');
        Schema::table('course_documents', function (Blueprint $table) {
            $table->dropColumn(['view_count', 'download_count']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['view_count', 'share_count', 'like_count']);
        });
        Schema::table('stories', function (Blueprint $table) {
            $table->dropColumn(['view_count', 'share_count']);
        });
    }
};
