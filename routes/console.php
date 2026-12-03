<?php

use App\Services\SubscriptionService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Daily: process subscription expirations
Schedule::call(function () {
    app(SubscriptionService::class)->processExpirations();
})->dailyAt('00:05')->name('process-subscription-expirations')->withoutOverlapping();

// Weekly: notify subscriptions expiring within 7 days
Schedule::command('app:notify-expiring-subscriptions')->weeklyOn(1, '08:00');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
