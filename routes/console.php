<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('facebook:sync-posts')
    ->everyFifteenMinutes()
    ->withoutOverlapping()
    ->when(fn (): bool => filled(config('services.facebook.page_id')) && filled(config('services.facebook.page_token')));

Schedule::command('sitemap:generate')
    ->dailyAt('03:00')
    ->timezone('Europe/Sofia')
    ->withoutOverlapping();

Schedule::command('posts:thumbnails')
    ->everyFifteenMinutes()
    ->withoutOverlapping();
