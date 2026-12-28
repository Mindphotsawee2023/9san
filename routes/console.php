<?php

use App\Services\SlipVerifier;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('slipok:retry {--limit=20}', function (SlipVerifier $verifier) {
    $sent = $verifier->retryDue(max(1, (int) $this->option('limit')));
    $this->info("Checked {$sent} slip(s) again.");
})->purpose('Check again slips SlipOK could not check earlier (bank down, delayed, network)');

// Runs only when the server's cron calls "php artisan schedule:run" every minute.
Schedule::command('slipok:retry')->everyFifteenMinutes()->withoutOverlapping();
