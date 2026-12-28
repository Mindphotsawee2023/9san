<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Results of automatic slip checks (SlipOK), one row per check.
 * claimed_ref holds the bank reference of a slip that passed, so one slip
 * can pay for only one booking, sign-up or order.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slip_checks', function (Blueprint $table) {
            $table->id();
            $table->morphs('checkable');
            $table->string('status', 10);
            $table->string('reason', 30)->nullable();
            $table->json('issues')->nullable();
            $table->string('message', 500)->nullable();
            $table->string('trans_ref', 64)->nullable()->index();
            $table->string('claimed_ref', 64)->nullable()->unique();
            $table->decimal('amount', 12, 2)->nullable();
            $table->decimal('expected_amount', 12, 2)->nullable();
            $table->string('sender_name', 150)->nullable();
            $table->string('sender_bank', 10)->nullable();
            $table->string('receiver_name', 150)->nullable();
            $table->string('receiver_bank', 10)->nullable();
            $table->string('receiver_account', 64)->nullable();
            $table->timestamp('trans_at')->nullable();
            $table->json('payload')->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('retry_after')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slip_checks');
    }
};
