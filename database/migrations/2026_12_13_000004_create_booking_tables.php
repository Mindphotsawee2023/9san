<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedTinyInteger('capacity')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamp('archived_at')->nullable();
            $table->string('legacy_code', 50)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('area_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // ช่วงเวลาจอง เจ้าของสวนเพิ่ม/แก้/เปิด-ปิดได้จากหลังบ้าน
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->json('label');
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('hours', 4, 1);
            $table->decimal('price', 10, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // วันปิด / ช่วงเวลาปิดเฉพาะวัน
        // time_slot_id ว่าง = ปิดทั้งวัน, area_id ว่าง = ปิดทุกพื้นที่
        Schema::create('closed_dates', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->foreignId('time_slot_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('area_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('date');
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->json('description')->nullable();
            $table->string('type', 10)->default('free'); // free | paid
            $table->decimal('price', 10, 2)->default(0);
            $table->string('unit', 50)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // รายการจองพื้นที่ทั้งหมด (ระบบจองพื้นที่ + รายการจองระบบเดิม source=legacy)
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->foreignId('area_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('time_slot_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('guests')->default(1);
            $table->unsignedTinyInteger('actual_guests')->nullable();
            $table->string('customer_name');
            $table->string('phone', 30);
            $table->text('note')->nullable();
            $table->unsignedTinyInteger('pet_count')->default(0);
            $table->string('pet_type', 100)->nullable();
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('payment_status', 20)->default('unverified'); // unverified | verified
            $table->string('slip_path')->nullable();
            $table->timestamp('payment_checked_at')->nullable();
            $table->foreignId('payment_checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 20)->default('pending'); // pending | confirmed | completed | cancelled
            $table->text('cancellation_policy_snapshot')->nullable();
            $table->timestamp('cancellation_accepted_at')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('source', 20)->default('workspace'); // workspace | legacy
            $table->string('legacy_slot', 50)->nullable();
            $table->timestamps();
            $table->index(['date', 'area_id', 'time_slot_id']);
            $table->index('status');
        });

        Schema::create('booking_service', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
            $table->foreignId('service_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_service');
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('services');
        Schema::dropIfExists('closed_dates');
        Schema::dropIfExists('time_slots');
        Schema::dropIfExists('area_images');
        Schema::dropIfExists('areas');
    }
};
