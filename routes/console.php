<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Batalkan pesanan yang tidak dibayar dalam 24 jam (jalankan: php artisan schedule:work)
\Illuminate\Support\Facades\Schedule::call(fn () => \App\Models\Order::batalkanKedaluwarsa())->everyMinute();
