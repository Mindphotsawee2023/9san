<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Selling apps: a price on each app, and the orders visitors send with a payment slip. */
    public function up(): void
    {
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->default(0)->after('link_url');
        });

        Schema::create('app_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            // Orders stay when an app is deleted; app_title keeps what was bought.
            $table->foreignId('showcase_app_id')->nullable()->constrained('showcase_apps')->nullOnDelete();
            $table->string('app_title', 200);
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('customer_name', 100);
            $table->string('phone', 30);
            $table->string('email', 150);
            $table->string('line_id', 60)->nullable();
            $table->text('note')->nullable();
            $table->string('slip_path')->nullable();
            $table->string('status', 20)->default('pending'); // pending | paid | cancelled
            $table->string('cancel_reason', 255)->nullable();
            $table->foreignId('checked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('consent_at')->nullable();
            $table->timestamps();

            $table->index(['showcase_app_id', 'status']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_orders');
        Schema::table('showcase_apps', function (Blueprint $table) {
            $table->dropColumn('price');
        });
    }
};
