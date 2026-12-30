<?php

use App\Jobs\ReconcilePendingPayments;
use App\Jobs\ReleaseExpiredReservations;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ReleaseExpiredReservations)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::job(new ReconcilePendingPayments)
    ->everyFiveMinutes()
    ->withoutOverlapping();

Schedule::command('ops:monitor')
    ->everyMinute()
    ->withoutOverlapping();
