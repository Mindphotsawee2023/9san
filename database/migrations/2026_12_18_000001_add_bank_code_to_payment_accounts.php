<?php

use App\Support\Banks;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Payment accounts pick a bank from a list (with its logo); null = another bank or PromptPay only. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->string('bank_code', 20)->nullable()->after('id');
        });

        // Existing accounts typed their bank by hand: match the ones that name a listed bank.
        foreach (DB::table('payment_accounts')->get(['id', 'bank_name']) as $account) {
            $code = Banks::guess($account->bank_name);
            if ($code !== null) {
                DB::table('payment_accounts')->where('id', $account->id)
                    ->update(['bank_code' => $code, 'bank_name' => Banks::LIST[$code]['th']]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('payment_accounts', function (Blueprint $table) {
            $table->dropColumn('bank_code');
        });
    }
};
