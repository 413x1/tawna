<?php

namespace App\Services;

use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Models\Izin;
use App\Models\Laporan;
use App\Models\PengaturanPengingat;
use App\Models\PengingatTerkirim;
use App\Models\Penugasan;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Penjadwal pengingat harian (DPPL 6.4, flowchart pengingat, KF-07.04, KF-07.05).
 * Sisa hari dihitung dengan hari kalender.
 */
class PengingatService
{
    public function __construct(private KalenderKerja $kalender, private NotifikasiService $notif) {}

    /** @return array{masa_tugas:int, izin:int, laporan:int, berakhir:int} */
    public function jalankan(?CarbonImmutable $hariIni = null): array
    {
        // Normalisasi ke tanggal murni (zona aplikasi) agar selisih dengan kolom DATE tepat bilangan bulat.
        $hariIni = CarbonImmutable::parse(($hariIni ?? $this->kalender->hariIni())->format('Y-m-d'));
        $ambang = PengaturanPengingat::where('aktif', true)->get()->groupBy('jenis')
            ->map(fn ($g) => $g->pluck('hari_sebelum')->sortDesc()->values());

        $hasil = ['masa_tugas' => 0, 'izin' => 0, 'laporan' => 0, 'berakhir' => 0];

        $aktif = Penugasan::where('status', StatusPenugasan::AKTIF)
            ->with('tawna', 'unitKerja', 'izin')
            ->withExists(['permohonan as ada_permohonan_lanjut' => fn ($q) => $q
                ->whereIn('status', StatusPermohonan::berjalan())
                ->whereHas('varian', fn ($v) => $v->whereIn('jenis_permohonan', ['PERPANJANGAN', 'EPO']))])
            ->withExists(['laporan as ada_evaluasi' => fn ($q) => $q->where('jenis', 'EVALUASI')])
            ->get();

        foreach ($aktif as $p) {
            $sisa = (int) $hariIni->diffInDays($p->tgl_selesai, false);

            // 4. Tandai BERAKHIR bila lewat tanggal selesai tanpa Perpanjangan/EPO.
            if ($sisa < 0 && ! $p->ada_permohonan_lanjut) {
                $p->update(['status' => StatusPenugasan::BERAKHIR]);
                $this->kirimKe($p, 'Masa tugas '.$p->tawna->nama_lengkap.' berakhir',
                    'Masa tugas telah lewat tanpa permohonan Perpanjangan atau EPO. Segera tindak lanjuti.');
                $hasil['berakhir']++;

                continue;
            }
            if ($p->ada_permohonan_lanjut) {
                continue;
            }

            // 1-2. Masa tugas.
            if ($this->lewatAmbang('PENUGASAN', $p->id, $sisa, $ambang->get('MASA_TUGAS', collect()))) {
                $this->kirimKe($p, "Masa tugas {$p->tawna->nama_lengkap} berakhir dalam {$sisa} hari",
                    'Ajukan permohonan Perpanjangan atau EPO sebelum '.$p->tgl_selesai->format('d-m-Y').'.');
                $hasil['masa_tugas']++;
            }

            // Izin aktif.
            foreach ($p->izin->whereNotNull('berlaku_sampai') as $izin) {
                $sisaIzin = (int) $hariIni->diffInDays($izin->berlaku_sampai, false);
                if ($sisaIzin >= 0 && $this->lewatAmbang('IZIN', $izin->id, $sisaIzin, $ambang->get('IZIN', collect()))) {
                    $this->kirimKe($p, "Izin {$this->labelIzin($izin)} {$p->tawna->nama_lengkap} berakhir dalam {$sisaIzin} hari",
                        "Nomor {$izin->nomor} berlaku sampai ".$izin->berlaku_sampai->format('d-m-Y').'.');
                    $hasil['izin']++;
                }
            }

            // 3. Laporan tahunan: sebelum ulang tahun tanggal mulai, bila laporan evaluasi periode itu belum ada.
            $ulangTahun = CarbonImmutable::parse($p->tgl_mulai)->addYear();
            $sisaLaporan = (int) $hariIni->diffInDays($ulangTahun, false);
            if (! $p->ada_evaluasi && $sisaLaporan >= 0
                && $this->lewatAmbang('LAPORAN', $p->id, $sisaLaporan, $ambang->get('LAPORAN', collect()))) {
                $this->kirimKe($p, "Laporan tahunan {$p->tawna->nama_lengkap}",
                    'Unggah laporan perkembangan TAWNA dan laporan evaluasi Unit Kerja sebelum '.$ulangTahun->format('d-m-Y').'.');
                $hasil['laporan']++;
            }
        }

        return $hasil;
    }

    /**
     * Kirim bila sisa <= ambang yang belum terkirim. Semua ambang yang sudah terlewati dicatat sekaligus
     * agar tidak terkirim beruntun (kunci: entitas, id, hari_sebelum).
     */
    private function lewatAmbang(string $entitas, int $id, int $sisa, Collection $ambang): bool
    {
        $terlewati = $ambang->filter(fn ($h) => $sisa <= $h);
        if ($terlewati->isEmpty()) {
            return false;
        }
        $sudah = PengingatTerkirim::where('entitas', $entitas)->where('entitas_id', $id)
            ->whereIn('hari_sebelum', $terlewati)->pluck('hari_sebelum');
        $baru = $terlewati->diff($sudah);
        if ($baru->isEmpty()) {
            return false;
        }
        PengingatTerkirim::insertOrIgnore($baru->map(fn ($h) => [
            'entitas' => $entitas, 'entitas_id' => $id, 'hari_sebelum' => $h, 'created_at' => now(),
        ])->values()->all());

        return true;
    }

    /** Penerima: Operator UK dan Verifikator Unor pemilik penugasan, tembusan Operator Biro. */
    private function kirimKe(Penugasan $p, string $judul, string $isi): void
    {
        $penerima = $this->notif->operatorUk($p->unit_kerja_id)
            ->merge($this->notif->verifikatorUnor($p->unitKerja->unit_organisasi_id))
            ->merge($this->notif->operatorBiro());
        $this->notif->kirim($penerima, $judul, $isi, '/tawna/'.$p->tawna_id);
    }

    private function labelIzin(Izin $izin): string
    {
        return str_replace('_', ' ', $izin->jenis_izin);
    }
}
