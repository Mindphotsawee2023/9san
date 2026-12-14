<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->json('title');
            $table->json('description')->nullable();
            $table->json('outline')->nullable();
            $table->json('audience')->nullable();
            $table->decimal('hours', 5, 1)->default(0);
            $table->unsignedInteger('capacity')->default(0);
            $table->decimal('price', 10, 2)->default(0);
            $table->string('badge', 10)->default('none'); // none | new | free
            $table->string('free_badge_bg', 20)->nullable();
            $table->string('free_badge_text', 20)->nullable();
            $table->string('image_path')->nullable();
            $table->json('venue')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('bank_name', 100)->nullable();
            $table->string('bank_holder', 150)->nullable();
            $table->string('bank_account', 50)->nullable();
            $table->string('payment_qr_url')->nullable();
            $table->boolean('is_published')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('legacy_id', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('course_agenda_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->json('activity');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('course_samples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10)->default('file'); // file | video
            $table->json('title')->nullable();
            $table->string('file_path')->nullable();
            $table->string('video_url')->nullable();
            $table->string('filename')->nullable();
            $table->string('mime', 100)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('instructors', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('position')->nullable();
            $table->json('background')->nullable();
            $table->json('skills')->nullable();
            $table->string('portrait_path')->nullable();
            $table->string('certificate_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('legacy_id', 100)->nullable();
            $table->timestamps();
        });

        Schema::create('course_instructor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instructor_id')->constrained()->cascadeOnDelete();
            $table->boolean('is_primary')->default(false);
            $table->unique(['course_id', 'instructor_id']);
        });

        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('capacity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('legacy_id', 100)->nullable();
            $table->timestamps();
            $table->index(['course_id', 'date']);
        });

        Schema::create('course_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('course_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('course_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 30);
            $table->string('line_id', 100)->nullable();
            $table->text('note')->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->boolean('payment_required')->default(false);
            $table->string('payment_status', 20)->default('not_required'); // not_required | pending | verified | rejected
            $table->string('slip_path')->nullable();
            $table->timestamp('payment_checked_at')->nullable();
            $table->foreignId('payment_checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('public_name_consent')->default(false);
            $table->string('status', 20)->default('pending'); // pending | confirmed | cancelled | completed
            $table->timestamp('consent_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index('status');
        });

        Schema::create('course_menu_items', function (Blueprint $table) {
            $table->id();
            $table->string('key', 50)->unique();
            $table->string('group', 20); // equipment | refreshment
            $table->json('title');
            $table->json('description')->nullable();
            $table->decimal('price', 10, 2)->default(0);
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_menu_items');
        Schema::dropIfExists('course_registrations');
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('course_instructor');
        Schema::dropIfExists('instructors');
        Schema::dropIfExists('course_samples');
        Schema::dropIfExists('course_agenda_items');
        Schema::dropIfExists('courses');
    }
};
