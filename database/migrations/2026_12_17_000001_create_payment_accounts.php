<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Several accounts for receiving money instead of one. Courses, areas and apps
     * choose which accounts they accept; bookings, sign-ups and app orders record
     * the account the customer paid into.
     *
     * Existing data is copied, never removed: the old single account (setting
     * payments.account) and each course's own bank details become accounts.
     */
    public function up(): void
    {
        Schema::create('payment_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('bank_name', 100);
            $table->string('holder', 150)->nullable();
            $table->string('account_number', 50)->nullable();
            $table->string('promptpay', 50)->nullable();
            $table->string('qr_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('payment_accountables', function (Blueprint $table) {
            $table->foreignId('payment_account_id')->constrained()->cascadeOnDelete();
            $table->string('payable_type', 40);
            $table->unsignedBigInteger('payable_id');
            $table->primary(['payment_account_id', 'payable_type', 'payable_id'], 'payment_accountables_primary');
            $table->index(['payable_type', 'payable_id']);
        });

        // The account the customer chose, plus a copy of its details at that moment.
        foreach (['bookings', 'course_registrations', 'app_orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('payment_account_id')->nullable()->constrained()->nullOnDelete();
                $table->string('payment_account_label', 255)->nullable();
            });
        }

        $this->copyExistingAccounts();
    }

    private function copyExistingAccounts(): void
    {
        $now = now();
        $clean = fn ($value) => ($value = trim((string) $value)) === '' ? null : $value;

        $stored = json_decode((string) DB::table('settings')->where('group', 'payments')->where('key', 'account')->value('value'), true);
        if (is_array($stored) && ($clean($stored['account'] ?? null) || $clean($stored['promptpay'] ?? null) || $clean($stored['qr'] ?? null))) {
            DB::table('payment_accounts')->insert([
                'bank_name' => $clean($stored['bank_name'] ?? null) ?? 'พร้อมเพย์',
                'holder' => $clean($stored['holder'] ?? null),
                'account_number' => $clean($stored['account'] ?? null),
                'promptpay' => $clean($stored['promptpay'] ?? null),
                'qr_path' => $clean($stored['qr'] ?? null),
                'is_active' => true,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Courses with the same bank details share one account (same as payment-accounts.sql).
        $copied = [];
        foreach (DB::table('courses')->whereNotNull('bank_name')->whereNotNull('bank_account')->orderBy('id')->get() as $course) {
            if (! $clean($course->bank_name) || ! $clean($course->bank_account)) {
                continue;
            }
            $row = [
                'bank_name' => $clean($course->bank_name),
                'holder' => $clean($course->bank_holder),
                'account_number' => $clean($course->bank_account),
                'qr_path' => $clean($course->payment_qr_url),
            ];
            $id = $copied[serialize($row)] ??= DB::table('payment_accounts')->insertGetId($row + [
                'promptpay' => null,
                'is_active' => true,
                'sort_order' => 10,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            DB::table('payment_accountables')->insert(['payment_account_id' => $id, 'payable_type' => 'course', 'payable_id' => $course->id]);
        }
    }

    public function down(): void
    {
        foreach (['bookings', 'course_registrations', 'app_orders'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('payment_account_id');
                $table->dropColumn('payment_account_label');
            });
        }
        Schema::dropIfExists('payment_accountables');
        Schema::dropIfExists('payment_accounts');
    }
};
