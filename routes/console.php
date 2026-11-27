<?php

use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Penjadwalan
|--------------------------------------------------------------------------
| Jalankan `php artisan schedule:work` agar jadwal pakan otomatis diproses
| setiap menit. Perintah ini juga bisa dipanggil manual dari halaman
| Simulasi Pakan ("Jalankan Simulasi Otomatis").
*/
Schedule::command('feeding:run-due')
    ->everyMinute()
    ->withoutOverlapping()
    ->onOneServer();
