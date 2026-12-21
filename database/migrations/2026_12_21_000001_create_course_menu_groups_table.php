<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Amenity groups the owner can add, and a free / paid type on every amenity.
 * The two groups that were fixed in code (equipment, refreshment) become rows,
 * named after their old heading rows. Nothing is removed: the old `group` column
 * and the two heading rows stay, unused.
 */
return new class extends Migration
{
    private const DEFAULTS = [
        'equipment' => ['courseEquipment', 1, ['th' => 'อุปกรณ์การเรียน', 'en' => 'Course equipment', 'zh' => '课程用具']],
        'refreshment' => ['courseRefreshments', 2, ['th' => 'เครื่องดื่มและอาหารว่าง', 'en' => 'Drinks and snacks', 'zh' => '饮品和小吃']],
    ];

    public function up(): void
    {
        Schema::create('course_menu_groups', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->json('title');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('course_menu_items', function (Blueprint $table) {
            $table->foreignId('group_id')->nullable()->after('group')->constrained('course_menu_groups')->restrictOnDelete();
            $table->boolean('is_free')->default(false)->after('price');
        });

        foreach (self::DEFAULTS as $key => [$headingKey, $sort, $title]) {
            $heading = DB::table('course_menu_items')->where('key', $headingKey)->value('title');
            $id = DB::table('course_menu_groups')->insertGetId([
                'key' => $key,
                'title' => $heading ?: json_encode($title, JSON_UNESCAPED_UNICODE),
                'is_active' => true,
                'sort_order' => $sort,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('course_menu_items')->where('group', $key)->update(['group_id' => $id]);
        }

        // Equipment is part of the course; drinks are sold at the garden.
        DB::table('course_menu_items')->where('group', 'equipment')->update(['is_free' => true]);
    }

    public function down(): void
    {
        Schema::table('course_menu_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('group_id');
            $table->dropColumn('is_free');
        });
        Schema::dropIfExists('course_menu_groups');
    }
};
