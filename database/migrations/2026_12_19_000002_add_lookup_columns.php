<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Check my booking" searches by phone or by the start of a name: keep the phone as
 * bare digits and index both, so a search reads a few rows instead of the whole table.
 */
return new class extends Migration
{
    /** table => name column */
    private const TABLES = ['bookings' => 'customer_name', 'course_registrations' => 'name'];

    public function up(): void
    {
        foreach (self::TABLES as $table => $name) {
            Schema::table($table, function (Blueprint $t) use ($name) {
                $t->string('phone_digits', 20)->nullable()->after('phone')->index();
                $t->index($name);
            });

            foreach (DB::table($table)->get(['id', 'phone']) as $row) {
                DB::table($table)->where('id', $row->id)->update(['phone_digits' => phone_digits($row->phone)]);
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table => $name) {
            Schema::table($table, function (Blueprint $t) use ($name) {
                $t->dropIndex([$name]);
                $t->dropIndex(['phone_digits']);
                $t->dropColumn('phone_digits');
            });
        }
    }
};
