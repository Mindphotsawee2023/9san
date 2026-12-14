<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Stats for an "Our Apps" page: visits, manual downloads and the owner's version history. */
    public function up(): void
    {
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->unsignedInteger('view_count')->default(0)->after('sort_order');
            $table->unsignedInteger('download_count')->default(0)->after('view_count');
            $table->json('versions')->nullable()->after('download_count');
        });
    }

    public function down(): void
    {
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->dropColumn(['view_count', 'download_count', 'versions']);
        });
    }
};
