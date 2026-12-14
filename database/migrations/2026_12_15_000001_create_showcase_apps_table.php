<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "Our Apps": programs built by the site's developer, each with screenshots, scope and a manual. */
    public function up(): void
    {
        Schema::create('showcase_apps', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('title');
            $table->json('summary')->nullable();
            $table->json('scope')->nullable();
            $table->json('manual')->nullable();
            $table->json('screenshots')->nullable();
            $table->string('manual_pdf_path')->nullable();
            $table->string('link_url', 500)->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('showcase_apps');
    }
};
