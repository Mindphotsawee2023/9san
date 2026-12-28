<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How a course's cover sits in its card and on its page, as for area photos:
 *   image_fit   = cover (fill the frame, crop; default) | contain (whole picture)
 *   image_focus = the part kept in view when cropped: tl t tr / l c r / bl b br (default c)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->string('image_fit', 10)->default('cover')->after('image_path');
            $table->string('image_focus', 2)->default('c')->after('image_fit');
        });
    }

    public function down(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['image_fit', 'image_focus']);
        });
    }
};
