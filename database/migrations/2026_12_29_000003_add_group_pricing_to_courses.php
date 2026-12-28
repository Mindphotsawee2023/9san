<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Single and group prices for a course.
 *   courses.price_mode  = free | single | group | both (price stays the single price, per person)
 *   courses.group_price = the price for one group of group_size people
 *   course_registrations.pricing = single | group; seats = seats the sign-up holds
 * Existing courses keep what they show: a price above 0 is "single", 0 is "free".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('price_mode', 10)->default('single')->after('price');
            $table->decimal('group_price', 10, 2)->default(0)->after('price_mode');
            $table->unsignedSmallInteger('group_size')->nullable()->after('group_price');
        });
        DB::table('courses')->where('price', '<=', 0)->update(['price_mode' => 'free']);

        Schema::table('course_registrations', function (Blueprint $table) {
            $table->string('pricing', 10)->default('single')->after('amount');
            $table->unsignedSmallInteger('seats')->default(1)->after('pricing');
        });
    }

    public function down(): void
    {
        Schema::table('course_registrations', function (Blueprint $table) {
            $table->dropColumn(['pricing', 'seats']);
        });
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['price_mode', 'group_price', 'group_size']);
        });
    }
};
