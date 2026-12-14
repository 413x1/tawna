<?php

namespace App\Services;

use App\Enums\JenisPermohonan;
use App\Models\DokumenPermohonan;
use App\Models\Izin;
use App\Models\Laporan;
use App\Models\Permohonan;
use App\Models\SyaratDokumen;
use Illuminate\Support\Collection;

/**
 * Daftar dokumen permohonan dari matriks syarat (DPPL 6.2, BR-08, KF-03.03, KF-10.07).
 */
class SyaratDokumenService
{
    /** Dokumen tahun sebelumnya yang diisi otomatis dari register izin (BR-07, KF-03.05). */
    private const DARI_IZIN = [
        'D17' => ['SP_SETNEG'],
        'D18' => ['RPTKA'],
        'D19' => ['ITAS', 'VITAS', 'MERP'],
        'D20' => ['IZIN_TINGGAL_DINAS'],
    ];

    /** Boarding pass dan stempel imigrasi hanya wajib bila TAWNA sudah keluar Indonesia (BR-11). */
    private const KODE_BOARDING_PASS = 'D22';

    /** Ringkasan syarat suatu varian untuk pratinjau wizard. */
    public function pratinjau(string $varianKode): Collection
    {
        return SyaratDokumen::query()
            ->where('varian_kode', $varianKode)
            ->whereIn('status', ['WAJIB', 'OPSIONAL'])
            ->with('jenisDokumen')
            ->get()
            ->sortBy('jenisDokumen.kode')
            ->values()
            ->map(fn ($s) => ['kode' => $s->jenisDokumen->kode, 'nama' => $s->jenisDokumen->nama, 'status' => $s->status]);
    }

    /** Membuat baris dokumen_permohonan sebagai salinan matriks saat permohonan dibuat. */
    public function siapkan(Permohonan $p): void
    {
        $p->loadMissing('varian', 'penugasan');
        $prefill = $this->berkasTahunSebelumnya($p);

        foreach ($this->pratinjauModel($p->varian_kode) as $s) {
            $kode = $s->jenisDokumen->kode;
            $status = $s->status;
            if ($kode === self::KODE_BOARDING_PASS && ! $p->sudah_keluar_indonesia) {
                $status = 'OPSIONAL';
            }

            DokumenPermohonan::create([
                'permohonan_id' => $p->id,
                'jenis_dokumen_id' => $s->jenis_dokumen_id,
                'status_syarat' => $status,
                'berkas_id' => $prefill[$kode] ?? null,
                'status_verifikasi' => 'BELUM',
            ]);
        }
    }

    /** Menyesuaikan sifat D22 bila isian "sudah keluar Indonesia" diubah. */
    public function sesuaikanBoardingPass(Permohonan $p): void
    {
        $wajibMenurutMatriks = SyaratDokumen::query()
            ->where('varian_kode', $p->varian_kode)
            ->whereHas('jenisDokumen', fn ($q) => $q->where('kode', self::KODE_BOARDING_PASS))
            ->value('status') === 'WAJIB';

        $p->dokumen()->whereHas('jenisDokumen', fn ($q) => $q->where('kode', self::KODE_BOARDING_PASS))
            ->update(['status_syarat' => $wajibMenurutMatriks && $p->sudah_keluar_indonesia ? 'WAJIB' : 'OPSIONAL']);
    }

    /** @return list<string> nama dokumen wajib yang belum diunggah */
    public function wajibKosong(Permohonan $p): array
    {
        return $p->dokumen()
            ->where('status_syarat', 'WAJIB')
            ->whereNull('berkas_id')
            ->with('jenisDokumen')
            ->get()
            ->map(fn ($d) => $d->jenisDokumen->nama)
            ->all();
    }

    private function pratinjauModel(string $varianKode): Collection
    {
        return SyaratDokumen::query()
            ->where('varian_kode', $varianKode)
            ->whereIn('status', ['WAJIB', 'OPSIONAL'])
            ->with('jenisDokumen')
            ->get();
    }

    /** @return array<string,int> kode jenis dokumen => berkas_id */
    private function berkasTahunSebelumnya(Permohonan $p): array
    {
        $jenis = $p->varian->jenis_permohonan;
        if ($jenis === JenisPermohonan::BARU) {
            return [];
        }

        $hasil = [];
        foreach (self::DARI_IZIN as $kode => $jenisIzin) {
            $id = Izin::where('penugasan_id', $p->penugasan_id)
                ->whereIn('jenis_izin', $jenisIzin)
                ->whereNotNull('berkas_id')
                ->latest('tgl_terbit')
                ->value('berkas_id');
            if ($id) {
                $hasil[$kode] = $id;
            }
        }

        $evaluasi = Laporan::where('penugasan_id', $p->penugasan_id)
            ->where('jenis', 'EVALUASI')
            ->latest('periode_selesai')
            ->value('berkas_id');
        if ($evaluasi) {
            $hasil['D16'] = $evaluasi;
        }

        return $hasil;
    }
}
