<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Models\Izin;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\TahapPermohonan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Dasbor dan rekap (F-11) sesuai cakupan pengguna.
 */
class RekapService
{
    public function __construct(private KalenderKerja $kalender, private SlaService $sla) {}

    private function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->kalender->hariIni()->format('Y-m-d'));
    }

    public function ringkasan(User $u): array
    {
        $hariIni = $this->hariIni();
        $batas90 = $hariIni->addDays(90);

        $aktif = Penugasan::dalamCakupan($u)->where('status', StatusPenugasan::AKTIF);
        $berjalan = Permohonan::dalamCakupan($u)->whereIn('status', StatusPermohonan::berjalan());

        $izinBerakhir = $this->izinAkanBerakhir($u, 90);

        return [
            'tawna_aktif' => (clone $aktif)->distinct()->count('tawna_id'),
            'unor_aktif' => (clone $aktif)->join('unit_kerja', 'unit_kerja.id', '=', 'penugasan.unit_kerja_id')
                ->distinct()->count('unit_kerja.unit_organisasi_id'),
            'permohonan_berjalan' => (clone $berjalan)->count(),
            'menunggu_verifikasi' => (clone $berjalan)->where('status', StatusPermohonan::MENUNGGU_VERIFIKASI)->count(),
            'menunggu_unor' => (clone $berjalan)->where('status', StatusPermohonan::MENUNGGU_UNOR)->count(),
            'terlambat_sla' => (clone $berjalan)->where('status', StatusPermohonan::DIPROSES_KL)
                ->whereDate('sla_batas', '<', $hariIni)->count(),
            'berakhir_90' => $izinBerakhir->count(),
            'berakhir_90_tanpa_permohonan' => $izinBerakhir->where('ada_permohonan', false)->count(),
            'laporan_belum' => (clone $aktif)->whereDoesntHave('laporan', fn ($q) => $q->where('jenis', 'EVALUASI'))
                ->whereDate('tgl_mulai', '<=', $hariIni->subMonths(10))->count(),
            'batas90' => $batas90->format('Y-m-d'),
        ];
    }

    /** Daftar permohonan yang perlu tindakan sesuai peran. */
    public function perluTindakan(User $u, ?string $status = null, int $batas = 10): Collection
    {
        $statusPeran = match ($u->peran) {
            Peran::OPERATOR_UK => [StatusPermohonan::DRAF, StatusPermohonan::DIKEMBALIKAN_UNOR, StatusPermohonan::DIKEMBALIKAN_BIRO],
            Peran::VERIFIKATOR_UNOR => [StatusPermohonan::MENUNGGU_UNOR, StatusPermohonan::DRAF, StatusPermohonan::DIKEMBALIKAN_BIRO],
            Peran::OPERATOR_BIRO => [StatusPermohonan::MENUNGGU_VERIFIKASI, StatusPermohonan::DIPROSES_KL],
            default => array_map(fn ($s) => StatusPermohonan::from($s), StatusPermohonan::berjalan()),
        };

        $q = Permohonan::dalamCakupan($u)
            ->with('penugasan.tawna.negara', 'penugasan.unitKerja.unitOrganisasi', 'varian', 'tahap')
            ->whereIn('status', $status ? [$status] : $statusPeran)
            ->orderByRaw('CASE WHEN sla_batas IS NULL THEN 1 ELSE 0 END')
            ->orderBy('sla_batas')
            ->latest('id')
            ->limit($batas);

        return $q->get()->map(fn (Permohonan $p) => $this->barisPermohonan($p));
    }

    public function barisPermohonan(Permohonan $p): array
    {
        $tahapAktif = $p->relationLoaded('tahap')
            ? ($p->tahap->firstWhere('status.value', '!=', 'TERBIT')?->urutan ?? $p->tahap->count())
            : null;

        return [
            'id' => $p->id,
            'nomor' => $p->nomorTampil(),
            'tawna' => $p->penugasan->tawna->nama_lengkap,
            'negara' => $p->penugasan->tawna->negara?->nama,
            'jenis_paspor' => $p->penugasan->tawna->jenis_paspor,
            'varian' => $p->varian_kode,
            'varian_nama' => $p->varian?->nama,
            'unor' => $p->penugasan->unitKerja->unitOrganisasi->nama,
            'unit_kerja' => $p->penugasan->unitKerja->nama,
            'status' => $p->status->value,
            'status_label' => $p->status->label(),
            'tahap' => $p->status === StatusPermohonan::DIPROSES_KL && $p->relationLoaded('tahap')
                ? ['aktif' => $tahapAktif, 'total' => $p->tahap->count()] : null,
            'sla' => $this->sla->ringkasan($p),
            'jalur' => $p->jalur_pengajuan,
            'tgl_dikirim' => $p->tgl_dikirim?->toIso8601String(),
        ];
    }

    /** Izin dan masa tugas yang berakhir dalam n hari (KF-11.03). */
    public function izinAkanBerakhir(User $u, int $hari): Collection
    {
        $hariIni = $this->hariIni();
        $sampai = $hariIni->addDays($hari);

        $lanjut = fn ($q) => $q->whereIn('status', StatusPermohonan::berjalan())
            ->whereHas('varian', fn ($v) => $v->whereIn('jenis_permohonan', ['PERPANJANGAN', 'EPO']));

        $izin = Izin::dalamCakupan($u)
            ->whereHas('penugasan', fn ($q) => $q->where('status', StatusPenugasan::AKTIF))
            ->whereBetween('berlaku_sampai', [$hariIni->format('Y-m-d'), $sampai->format('Y-m-d')])
            ->with(['penugasan.tawna', 'penugasan.unitKerja.unitOrganisasi'])
            ->get()
            ->map(fn (Izin $i) => [
                'jenis' => str_replace('_', ' ', $i->jenis_izin),
                'tawna' => $i->penugasan->tawna->nama_lengkap,
                'tawna_id' => $i->penugasan->tawna_id,
                'unor' => $i->penugasan->unitKerja->unitOrganisasi->nama,
                'tanggal' => $i->berlaku_sampai->format('Y-m-d'),
                'sisa_hari' => (int) $hariIni->diffInDays($i->berlaku_sampai, false),
                'ada_permohonan' => $i->penugasan->permohonan()->where($lanjut)->exists(),
            ]);

        $tugas = Penugasan::dalamCakupan($u)->where('status', StatusPenugasan::AKTIF)
            ->whereBetween('tgl_selesai', [$hariIni->format('Y-m-d'), $sampai->format('Y-m-d')])
            ->with('tawna', 'unitKerja.unitOrganisasi')
            ->get()
            ->map(fn (Penugasan $p) => [
                'jenis' => 'Masa tugas',
                'tawna' => $p->tawna->nama_lengkap,
                'tawna_id' => $p->tawna_id,
                'unor' => $p->unitKerja->unitOrganisasi->nama,
                'tanggal' => $p->tgl_selesai->format('Y-m-d'),
                'sisa_hari' => (int) $hariIni->diffInDays($p->tgl_selesai, false),
                'ada_permohonan' => $p->permohonan()->where($lanjut)->exists(),
            ]);

        return $izin->concat($tugas)->sortBy('sisa_hari')->values();
    }

    /** Agregat TAWNA aktif per Unor, skema, negara (KF-11.01). */
    public function agregatTawnaAktif(User $u): array
    {
        $basis = Penugasan::dalamCakupan($u)->where('penugasan.status', StatusPenugasan::AKTIF)
            ->join('unit_kerja', 'unit_kerja.id', '=', 'penugasan.unit_kerja_id')
            ->join('unit_organisasi', 'unit_organisasi.id', '=', 'unit_kerja.unit_organisasi_id')
            ->join('kerja_sama', 'kerja_sama.id', '=', 'penugasan.kerja_sama_id')
            ->join('tawna', 'tawna.id', '=', 'penugasan.tawna_id')
            ->join('negara', 'negara.kode', '=', 'tawna.kewarganegaraan');

        $per = fn (string $kolom) => (clone $basis)->select(DB::raw("{$kolom} as label"), DB::raw('COUNT(DISTINCT penugasan.tawna_id) as jumlah'))
            ->groupBy(DB::raw($kolom))->orderByDesc('jumlah')->get()->map(fn ($r) => ['label' => $r->label, 'jumlah' => (int) $r->jumlah]);

        return [
            'unor' => $per('unit_organisasi.nama'),
            'skema' => $per("CASE WHEN kerja_sama.skema = 'B2G' THEN 'B2G paspor umum' WHEN kerja_sama.colombo_plan_jica = 1 THEN 'G2G Colombo Plan-JICA' WHEN tawna.jenis_paspor = 'DINAS' THEN 'G2G paspor dinas' ELSE 'G2G paspor umum' END"),
            'negara' => $per('negara.nama'),
        ];
    }

    /** Permohonan per status (KF-11.02). */
    public function permohonanPerStatus(User $u): Collection
    {
        $hitung = Permohonan::dalamCakupan($u)->select('status', DB::raw('COUNT(*) as jumlah'))->groupBy('status')
            ->pluck('jumlah', 'status');

        return collect(StatusPermohonan::cases())->map(fn ($s) => [
            'status' => $s->value, 'label' => $s->label(), 'jumlah' => (int) ($hitung[$s->value] ?? 0),
        ]);
    }

    /** Kinerja SLA per varian dan rata-rata durasi per tahap K/L (KF-11.05). */
    public function kinerjaSla(User $u, ?int $tahun = null): array
    {
        $q = Permohonan::dalamCakupan($u)->whereNotNull('tgl_lengkap')->with('varian');
        if ($tahun) {
            $q->whereYear('tgl_lengkap', $tahun);
        }
        $data = $q->get()->map(fn ($p) => ['varian' => $p->varian_kode, 'sla' => $this->sla->ringkasan($p), 'selesai' => $p->status === StatusPermohonan::SELESAI]);

        $perVarian = $data->groupBy('varian')->map(fn ($g, $k) => [
            'varian' => $k,
            'jumlah' => $g->count(),
            'selesai' => $g->where('selesai', true)->count(),
            'tepat_waktu' => $g->filter(fn ($r) => $r['sla']['sisa'] >= 0)->count(),
            'rata_hk' => round($g->avg(fn ($r) => $r['sla']['terpakai']), 1),
            'sla_hk' => $g->first()['sla']['sla_hk'],
        ])->sortKeys()->values();

        $tahap = TahapPermohonan::whereNotNull('tgl_ajuan')->whereNotNull('tgl_terbit')
            ->whereHas('permohonan', fn ($p) => $p->dalamCakupan($u))
            ->with('tahapVarian')->get()
            ->groupBy(fn ($t) => $t->tahapVarian->instansi)
            ->map(fn ($g, $instansi) => [
                'instansi' => $instansi,
                'jumlah' => $g->count(),
                'rata_hk' => round($g->avg(fn ($t) => $this->sla->durasiTahap($t)), 1),
            ])->values();

        $total = $data->count();

        return [
            'per_varian' => $perVarian,
            'per_instansi' => $tahap,
            'persen_tepat' => $total ? round($data->filter(fn ($r) => $r['sla']['sisa'] >= 0)->count() / $total * 100, 1) : null,
            'total' => $total,
        ];
    }
}
