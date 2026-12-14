<?php

namespace App\Http\Middleware;

use App\Enums\Peran;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $u = $request->user();

        return [
            ...parent::share($request),
            'app' => ['nama' => config('app.name'), 'maks_unggah_kb' => config('tawna.maks_unggah_kb')],
            'auth' => $u ? [
                'user' => [
                    'id' => $u->id,
                    'nama' => $u->nama,
                    'email' => $u->email,
                    'peran' => $u->peran->value,
                    'peran_label' => $u->peran->label(),
                    'uraian' => $u->uraianPeran(),
                    'unit_kerja_id' => $u->unit_kerja_id,
                    'unit_organisasi_id' => $u->unit_organisasi_id,
                ],
                'menu' => $this->menu($u->peran),
                'notif_belum_dibaca' => fn () => Notifikasi::where('pengguna_id', $u->id)->whereNull('dibaca_at')->count(),
            ] : null,
            'flash' => [
                'sukses' => fn () => $request->session()->get('sukses'),
                'galat' => fn () => $request->session()->get('galat'),
                'info' => fn () => $request->session()->get('info'),
            ],
        ];
    }

    /** Navigasi samping per peran (SKPL 5.1). */
    private function menu(Peran $p): array
    {
        $m = [['label' => 'Dasbor', 'href' => '/dasbor', 'pola' => 'dasbor']];
        if ($p !== Peran::ADMIN) {
            $m[] = ['label' => 'Permohonan', 'href' => '/permohonan', 'pola' => 'permohonan'];
        }
        if (in_array($p, [Peran::VERIFIKATOR_UNOR, Peran::PIMPINAN], true)) {
            $m[] = ['label' => 'Persetujuan Unor', 'href' => '/permohonan?antrian=unor', 'pola' => 'antrian=unor'];
        }
        if (in_array($p, [Peran::OPERATOR_BIRO, Peran::PIMPINAN], true)) {
            $m[] = ['label' => 'Verifikasi Biro', 'href' => '/permohonan?antrian=biro', 'pola' => 'antrian=biro'];
        }
        if ($p !== Peran::ADMIN) {
            $m[] = ['label' => 'Register TAWNA', 'href' => '/tawna', 'pola' => 'tawna'];
            $m[] = ['label' => 'Laporan tahunan', 'href' => '/laporan', 'pola' => 'laporan'];
            $m[] = ['label' => 'Rekap dan laporan', 'href' => '/rekap', 'pola' => 'rekap'];
        }
        if (in_array($p, [Peran::OPERATOR_BIRO], true)) {
            $m[] = ['label' => 'Log audit', 'href' => '/admin/audit', 'pola' => 'admin/audit'];
        }
        if ($p === Peran::ADMIN) {
            $m[] = ['label' => 'Pengguna', 'href' => '/admin/pengguna', 'pola' => 'admin/pengguna'];
            $m[] = ['label' => 'Matriks syarat', 'href' => '/admin/matriks', 'pola' => 'admin/matriks'];
            $m[] = ['label' => 'Varian, tahap, SLA', 'href' => '/admin/varian', 'pola' => 'admin/varian'];
            $m[] = ['label' => 'Data master', 'href' => '/admin/master/unit-organisasi', 'pola' => 'admin/master'];
            $m[] = ['label' => 'Hari libur & pengingat', 'href' => '/admin/kalender', 'pola' => 'admin/kalender'];
            $m[] = ['label' => 'Log audit', 'href' => '/admin/audit', 'pola' => 'admin/audit'];
        }

        return $m;
    }
}
