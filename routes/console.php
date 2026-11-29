<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Support\Pemantau;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('pemantauan:jalankan', function () {
    Pemantau::run();
    $this->info('Pemantauan selesai.');
})->purpose('Menjalankan aturan pemantauan otomatis');

Schedule::command('pemantauan:jalankan')->everyTenMinutes()->withoutOverlapping();
