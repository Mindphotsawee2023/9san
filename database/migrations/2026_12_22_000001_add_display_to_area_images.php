<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How an area photo sits in its card frame: filled and cropped around a chosen
 * point (cover), or whole (contain). Existing photos get cover / center, which is
 * exactly how they show today.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('area_images', function (Blueprint $table) {
            $table->string('fit', 10)->default('cover')->after('path');
            $table->string('focus', 2)->default('c')->after('fit');
        });
    }

    public function down(): void
    {
        Schema::table('area_images', function (Blueprint $table) {
            $table->dropColumn(['fit', 'focus']);
        });
    }
};
