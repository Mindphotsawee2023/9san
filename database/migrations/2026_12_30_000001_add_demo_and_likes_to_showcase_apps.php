<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Our Services: how many visitors opened the demo, likes (one row per visitor, an anonymous
 * cookie id stored hashed), and a per-category heading for the scope list ("ขอบเขตเว็บ").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->unsignedInteger('demo_count')->default(0);
            $table->unsignedInteger('like_count')->default(0);
        });

        Schema::create('showcase_app_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('showcase_app_id')->constrained()->cascadeOnDelete();
            $table->char('visitor', 64);
            $table->timestamp('created_at')->nullable();
            $table->unique(['showcase_app_id', 'visitor']);
        });

        Schema::table('service_categories', function (Blueprint $table) {
            $table->json('scope_title')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('service_categories', function (Blueprint $table) {
            $table->dropColumn('scope_title');
        });
        Schema::dropIfExists('showcase_app_likes');
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->dropColumn(['demo_count', 'like_count']);
        });
    }
};
