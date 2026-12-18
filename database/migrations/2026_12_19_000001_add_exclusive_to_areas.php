<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * An area either shares its seats (a slot stays bookable until the people booked
 * reach its capacity) or is taken whole by one booking, as every area was before.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->boolean('exclusive')->default(false)->after('capacity');
        });
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('exclusive');
        });
    }
};
