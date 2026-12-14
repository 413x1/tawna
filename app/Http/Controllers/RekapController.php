<?php

namespace App\Http\Controllers;

use App\Exports\RekapExport;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Services\RekapService;
use App\Services\SlaService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Maatwebsite\Excel\Facades\Excel;

/** Rekap dan ekspor (F-11). */
class RekapController extends Controller
{
    public function index(Request $request, RekapService $rekap): Response
    {
        $u = $request->user();
        $tahun = $request->integer('tahun') ?: null;

        return Inertia::render('Rekap/Index', [
            'agregat' => $rekap->agregatTawnaAktif($u),
            'perStatus' => $rekap->permohonanPerStatus($u),
            'kinerja' => $rekap->kinerjaSla($u, $tahun),
            'akanBerakhir' => $rekap->izinAkanBerakhir($u, 90),
            'ringkasan' => $rekap->ringkasan($u),
            'tahun' => $tahun,
        ]);
    }

    public function ekspor(Request $request, SlaService $sla, RekapService $rekap)
    {
        $data = $request->validate(['format' => 'required|in:xlsx,pdf', 'jenis' => 'required|in:tawna,permohonan']);
        $u = $request->user();
        [$judul, $kolom, $baris] = $data['jenis'] === 'tawna' ? $this->tawna($u) : $this->permohonan($u, $sla);
        $berkas = 'rekap-'.$data['jenis'].'-'.now(config('tawna.zona'))->format('Ymd-His');

        app(\App\Services\AuditLogger::class)->catat('EKSPOR', 'rekap', null, null, ['jenis' => $data['jenis'], 'format' => $data['format']]);

        if ($data['format'] === 'xlsx') {
            return Excel::download(new RekapExport($kolom, $baris), $berkas.'.xlsx');
        }

        return Pdf::loadView('pdf.rekap', [
            'judul' => $judul,
            'kolom' => $kolom,
            'baris' => $baris,
            'ringkasan' => $rekap->ringkasan($u),
            'pengguna' => $u,
            'waktu' => now(config('tawna.zona')),
        ])->setPaper('a4', 'landscape')->download($berkas.'.pdf');
    }

    private function tawna($u): array
    {
        $baris = Penugasan::dalamCakupan($u)->with('tawna.negara', 'unitKerja.unitOrganisasi', 'kerjaSama.mitra')
            ->orderBy('status')->orderBy('tgl_selesai')->get()
            ->map(fn ($p) => [
                $p->tawna->nama_lengkap, $p->tawna->negara?->nama, $p->tawna->jenis_paspor,
                $p->kerjaSama->skema.($p->kerjaSama->colombo_plan_jica ? ' JICA' : ''), $p->kerjaSama->mitra->nama,
                $p->unitKerja->unitOrganisasi->nama, $p->unitKerja->nama, $p->jabatan,
                $p->tgl_mulai->format('d-m-Y'), $p->tgl_selesai->format('d-m-Y'), $p->status->value,
            ])->all();

        return ['Rekap TAWNA dan penugasan', ['Nama', 'Negara', 'Paspor', 'Skema', 'Mitra', 'Unor', 'Unit Kerja', 'Jabatan', 'Mulai', 'Selesai', 'Status'], $baris];
    }

    private function permohonan($u, SlaService $sla): array
    {
        $baris = Permohonan::dalamCakupan($u)->with('penugasan.tawna', 'penugasan.unitKerja.unitOrganisasi', 'varian')
            ->latest('id')->get()
            ->map(function ($p) use ($sla) {
                $s = $sla->ringkasan($p);

                return [
                    $p->nomorTampil(), $p->penugasan->tawna->nama_lengkap, $p->varian_kode, $p->varian->nama,
                    $p->penugasan->unitKerja->unitOrganisasi->nama, $p->status->label(),
                    $p->tgl_dikirim?->setTimezone(config('tawna.zona'))->format('d-m-Y'), $p->tgl_lengkap?->format('d-m-Y'),
                    $p->sla_batas?->format('d-m-Y'), $s['mulai'] ? $s['terpakai'].'/'.$s['sla_hk'] : '-',
                    match ($s['indikator']) { 'TERLAMBAT' => 'Terlambat', 'MENDEKATI' => 'Mendekati', 'TEPAT_WAKTU' => 'Tepat waktu', default => '-' },
                ];
            })->all();

        return ['Rekap permohonan dan SLA', ['Nomor', 'TAWNA', 'Varian', 'Nama varian', 'Unor', 'Status', 'Dikirim', 'Lengkap', 'Batas SLA', 'HK terpakai', 'Indikator'], $baris];
    }
}
