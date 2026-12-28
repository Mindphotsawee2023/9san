<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Our Services" (formerly "Our Apps"): categories an item can sit in (several each),
 * and the works shown on an item's page.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_categories', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->string('slug', 80)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('service_category_showcase_app', function (Blueprint $table) {
            $table->foreignId('service_category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('showcase_app_id')->constrained()->cascadeOnDelete();
            $table->primary(['service_category_id', 'showcase_app_id']);
        });

        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->json('works')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->dropColumn('works');
        });
        Schema::dropIfExists('service_category_showcase_app');
        Schema::dropIfExists('service_categories');
    }
};
