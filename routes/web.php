<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\KalenderController;
use App\Http\Controllers\Admin\MasterController;
use App\Http\Controllers\Admin\MatriksController;
use App\Http\Controllers\Admin\PenggunaController;
use App\Http\Controllers\Admin\VarianController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BerkasController;
use App\Http\Controllers\DasborController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\PenugasanController;
use App\Http\Controllers\PermohonanController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\TawnaController;
use Illuminate\Support\Facades\Route;

/*
| Rute web (DPPL bagian 7). Semua rute di luar login memakai auth, pemeriksaan peran, dan cakupan data
| (Model::dalamCakupan + findOrFail → 404 bila di luar cakupan).
*/

Route::redirect('/', '/dasbor');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/login/sso', [LoginController::class, 'sso']);
    Route::get('/login/otp', [LoginController::class, 'showOtp']);
    Route::post('/login/otp', [LoginController::class, 'verifikasiOtp'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout']);
    Route::get('/dasbor', DasborController::class);
    Route::get('/profil', [ProfilController::class, 'edit']);
    Route::put('/profil', [ProfilController::class, 'update']);
    Route::put('/profil/sandi', [ProfilController::class, 'sandi']);

    Route::get('/notifikasi', [NotifikasiController::class, 'index']);
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua']);
    Route::get('/notifikasi/{id}/buka', [NotifikasiController::class, 'baca'])->whereNumber('id');

    Route::get('/berkas/{id}', BerkasController::class)->whereNumber('id');

    $bukanAdmin = 'peran:OPERATOR_UK,VERIFIKATOR_UNOR,OPERATOR_BIRO,PIMPINAN';
    $pengaju = 'peran:OPERATOR_UK,VERIFIKATOR_UNOR';

    Route::middleware($bukanAdmin)->group(function () use ($pengaju) {
        // Register TAWNA dan penugasan (F-02)
        Route::get('/tawna', [TawnaController::class, 'index']);
        Route::get('/tawna/baru', [TawnaController::class, 'create'])->middleware($pengaju);
        Route::post('/tawna', [TawnaController::class, 'store'])->middleware($pengaju);
        Route::get('/tawna/{id}', [TawnaController::class, 'show'])->whereNumber('id');
        Route::get('/tawna/{id}/ubah', [TawnaController::class, 'edit'])->whereNumber('id')->middleware('peran:OPERATOR_UK,VERIFIKATOR_UNOR,OPERATOR_BIRO');
        Route::put('/tawna/{id}', [TawnaController::class, 'update'])->whereNumber('id')->middleware('peran:OPERATOR_UK,VERIFIKATOR_UNOR,OPERATOR_BIRO');
        Route::post('/tawna/{id}/penugasan', [PenugasanController::class, 'store'])->whereNumber('id')->middleware($pengaju);
        Route::put('/penugasan/{id}', [PenugasanController::class, 'update'])->whereNumber('id')->middleware($pengaju);

        // Permohonan, alur kerja, tahap K/L (F-03, F-05, F-06)
        Route::get('/permohonan', [PermohonanController::class, 'index']);
        Route::get('/permohonan/baru', [PermohonanController::class, 'create'])->middleware($pengaju);
        Route::post('/permohonan', [PermohonanController::class, 'store'])->middleware($pengaju);
        Route::get('/permohonan/{id}', [PermohonanController::class, 'show'])->whereNumber('id');
        Route::post('/permohonan/{id}/dokumen/{dok}', [PermohonanController::class, 'unggah'])->whereNumber(['id', 'dok'])->middleware($pengaju);
        Route::put('/permohonan/{id}/keluar', [PermohonanController::class, 'keluar'])->whereNumber('id')->middleware($pengaju);
        Route::post('/permohonan/{id}/transisi', [PermohonanController::class, 'transisi'])->whereNumber('id');
        Route::put('/permohonan/{id}/dokumen/{dok}/verifikasi', [PermohonanController::class, 'verifikasi'])->whereNumber(['id', 'dok'])->middleware('peran:OPERATOR_BIRO');
        Route::post('/permohonan/{id}/tahap/{tahap}', [PermohonanController::class, 'tahap'])->whereNumber(['id', 'tahap'])->middleware('peran:OPERATOR_BIRO');

        // Pelaporan tahunan (F-09)
        Route::get('/laporan', [LaporanController::class, 'index']);
        Route::get('/laporan/baru', [LaporanController::class, 'create'])->middleware('peran:OPERATOR_UK');
        Route::post('/laporan', [LaporanController::class, 'store'])->middleware('peran:OPERATOR_UK');
        Route::put('/laporan/{id}/terima', [LaporanController::class, 'terima'])->whereNumber('id')->middleware('peran:VERIFIKATOR_UNOR');

        // Rekap (F-11)
        Route::get('/rekap', [RekapController::class, 'index']);
        Route::get('/rekap/ekspor', [RekapController::class, 'ekspor']);
    });

    Route::get('/admin/audit', [AuditController::class, 'index'])->middleware('peran:ADMIN,OPERATOR_BIRO');

    Route::prefix('admin')->middleware('peran:ADMIN')->group(function () {
        Route::get('/pengguna', [PenggunaController::class, 'index']);
        Route::post('/pengguna', [PenggunaController::class, 'store']);
        Route::put('/pengguna/{id}', [PenggunaController::class, 'update'])->whereNumber('id');

        Route::get('/matriks', [MatriksController::class, 'index']);
        Route::put('/matriks', [MatriksController::class, 'update']);

        Route::get('/varian', [VarianController::class, 'index']);
        Route::put('/varian/{kode}', [VarianController::class, 'update']);
        Route::post('/varian/{kode}/tahap', [VarianController::class, 'simpanTahap']);
        Route::put('/varian/{kode}/tahap/{id}', [VarianController::class, 'simpanTahap'])->whereNumber('id');
        Route::delete('/varian/{kode}/tahap/{id}', [VarianController::class, 'hapusTahap'])->whereNumber('id');

        Route::get('/kalender', [KalenderController::class, 'index']);
        Route::post('/kalender/libur', [KalenderController::class, 'simpanLibur']);
        Route::delete('/kalender/libur/{tanggal}', [KalenderController::class, 'hapusLibur']);
        Route::post('/kalender/pengingat', [KalenderController::class, 'simpanPengingat']);
        Route::put('/kalender/pengingat/{id}', [KalenderController::class, 'simpanPengingat'])->whereNumber('id');
        Route::delete('/kalender/pengingat/{id}', [KalenderController::class, 'hapusPengingat'])->whereNumber('id');

        Route::get('/master/{entitas}', [MasterController::class, 'index']);
        Route::post('/master/{entitas}', [MasterController::class, 'store']);
        Route::put('/master/{entitas}/{kunci}', [MasterController::class, 'update']);
    });
});
