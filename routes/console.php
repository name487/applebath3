<?php

use App\Models\ShiprocketLog;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/* Shiprocket API logs older than 90 days are removed every day (needs the scheduler: php artisan schedule:run). */
Schedule::command('model:prune', ['--model' => [ShiprocketLog::class]])->daily();
