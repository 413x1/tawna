<?php

use App\Services\PengingatService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/* Penjadwal pengingat harian 06.00 WIB (DPPL 6.4, UC15). */
Artisan::command('tawna:pengingat', function (PengingatService $svc) {
    $h = $svc->jalankan();
    $this->info("Pengingat terkirim: masa tugas {$h['masa_tugas']}, izin {$h['izin']}, laporan {$h['laporan']}; ditandai berakhir {$h['berakhir']}.");
})->purpose('Kirim pengingat masa tugas, izin, dan laporan tahunan');

Schedule::command('tawna:pengingat')
    ->dailyAt(config('tawna.jam_pengingat'))
    ->timezone(config('tawna.zona'))
    ->withoutOverlapping()
    ->onOneServer();
