<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusPermohonan as S;
use App\Enums\StatusTahap;
use App\Events\PermohonanStatusChanged;
use App\Models\Permohonan;
use App\Models\RiwayatStatus;
use App\Models\TahapPermohonan;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * State machine permohonan (DPPL bagian 5). Hanya 14 transisi yang sah; semua berjalan dalam satu
 * transaksi, menulis riwayat_status, lalu memicu event PermohonanStatusChanged (D3).
 */
class WorkflowService
{
    /** Pelaku khusus: pengaju sesuai jalur (Operator UK untuk jalur Unit Kerja, Verifikator Unor untuk jalur Unor). */
    private const PENGAJU = 'PENGAJU';

    /**
     * kode => [dari, aksi, ke, pelaku, jalur (null = semua), catatan wajib]
     */
    public const TRANSISI = [
        'T1' => [S::DRAF, 'kirim', S::MENUNGGU_UNOR, Peran::OPERATOR_UK, 'UNIT_KERJA', false],
        'T2' => [S::DRAF, 'batalkan', S::DIBATALKAN, self::PENGAJU, null, false],
        'T3' => [S::MENUNGGU_UNOR, 'setujui', S::MENUNGGU_VERIFIKASI, Peran::VERIFIKATOR_UNOR, null, false],
        'T4' => [S::MENUNGGU_UNOR, 'kembalikan', S::DIKEMBALIKAN_UNOR, Peran::VERIFIKATOR_UNOR, null, true],
        'T5' => [S::DIKEMBALIKAN_UNOR, 'kirim', S::MENUNGGU_UNOR, Peran::OPERATOR_UK, null, false],
        'T6' => [S::DIKEMBALIKAN_UNOR, 'batalkan', S::DIBATALKAN, Peran::OPERATOR_UK, null, false],
        'T7' => [S::MENUNGGU_VERIFIKASI, 'lengkap', S::DIPROSES_KL, Peran::OPERATOR_BIRO, null, false],
        'T8' => [S::MENUNGGU_VERIFIKASI, 'kembalikan', S::DIKEMBALIKAN_BIRO, Peran::OPERATOR_BIRO, null, false],
        'T9' => [S::DIKEMBALIKAN_BIRO, 'kirim', S::MENUNGGU_VERIFIKASI, self::PENGAJU, null, false],
        'T10' => [S::DIKEMBALIKAN_BIRO, 'batalkan', S::DIBATALKAN, self::PENGAJU, null, false],
        'T11' => [S::MENUNGGU_VERIFIKASI, 'tolak', S::DITOLAK, Peran::OPERATOR_BIRO, null, true],
        'T12' => [S::DIPROSES_KL, 'tutup', S::SELESAI, Peran::OPERATOR_BIRO, null, false],
        'T13' => [S::DIPROSES_KL, 'tolak', S::DITOLAK, Peran::OPERATOR_BIRO, null, true],
        'T14' => [S::DRAF, 'kirim', S::MENUNGGU_VERIFIKASI, Peran::VERIFIKATOR_UNOR, 'UNOR', false],
    ];

    public const LABEL_AKSI = [
        'kirim' => 'Kirim', 'batalkan' => 'Batalkan', 'setujui' => 'Setujui', 'kembalikan' => 'Kembalikan',
        'lengkap' => 'Nyatakan lengkap', 'tolak' => 'Tolak', 'tutup' => 'Tutup permohonan',
    ];

    public function __construct(
        private SyaratDokumenService $syarat,
        private SlaService $sla,
        private KalenderKerja $kalender,
        private PenugasanService $penugasan,
    ) {}

    /** Cari kode transisi untuk aksi pada status saat ini. */
    public function cari(Permohonan $p, string $aksi): ?string
    {
        foreach (self::TRANSISI as $kode => [$dari, $a, , , $jalur]) {
            if ($dari === $p->status && $a === $aksi && ($jalur === null || $jalur === $p->jalur_pengajuan)) {
                return $kode;
            }
        }

        return null;
    }

    /** Aksi yang boleh dijalankan pengguna ini (untuk tombol di antarmuka). */
    public function aksiTersedia(Permohonan $p, User $u): array
    {
        $hasil = [];
        foreach (self::TRANSISI as $kode => [$dari, $aksi, , , $jalur, $catatan]) {
            if ($dari === $p->status && ($jalur === null || $jalur === $p->jalur_pengajuan) && $this->pelakuSah($kode, $p, $u)) {
                $hasil[] = ['kode' => $kode, 'aksi' => $aksi, 'label' => self::LABEL_AKSI[$aksi], 'catatan_wajib' => $catatan];
            }
        }

        return $hasil;
    }

    public function jalankan(Permohonan $p, string $aksi, User $u, ?string $catatan = null): Permohonan
    {
        $hasil = $this->jalankanDalamTransaksi($p, $aksi, $u, $catatan);
        $p->refresh(); // objek milik pemanggil ikut mutakhir

        return $hasil;
    }

    private function jalankanDalamTransaksi(Permohonan $p, string $aksi, User $u, ?string $catatan): Permohonan
    {
        return DB::transaction(function () use ($p, $aksi, $u, $catatan) {
            $p = Permohonan::whereKey($p->id)->lockForUpdate()->firstOrFail();
            $kode = $this->cari($p, $aksi);
            if (! $kode) {
                throw ValidationException::withMessages([
                    'aksi' => "Aksi '{$aksi}' tidak sah untuk status {$p->status->label()}.",
                ]);
            }
            if (! $this->pelakuSah($kode, $p, $u)) {
                abort(403, 'Peran Anda tidak berhak menjalankan aksi ini.');
            }

            [$dari, , $ke, , , $catatanWajib] = self::TRANSISI[$kode];
            if ($catatanWajib && blank($catatan)) {
                throw ValidationException::withMessages(['catatan' => 'Catatan atau alasan wajib diisi.']);
            }

            $this->periksaSyarat($kode, $p, $catatan);
            $this->terapkanEfek($kode, $p, $u, $catatan);

            $p->status = $ke;
            $p->updated_by = $u->id;
            $p->save();

            RiwayatStatus::create([
                'permohonan_id' => $p->id,
                'kode_transisi' => $kode,
                'status_dari' => $dari->value,
                'status_ke' => $ke->value,
                'oleh' => $u->id,
                'catatan' => $catatan,
            ]);

            app(AuditLogger::class)->catat('TRANSISI', 'permohonan', $p->id,
                ['status' => $dari->value], ['status' => $ke->value, 'kode' => $kode, 'catatan' => $catatan]);

            DB::afterCommit(fn () => PermohonanStatusChanged::dispatch($p->fresh(), $kode, $dari, $ke, $u, $catatan));

            return $p;
        });
    }

    private function pelakuSah(string $kode, Permohonan $p, User $u): bool
    {
        $pelaku = self::TRANSISI[$kode][3];
        if ($pelaku === self::PENGAJU) {
            $pelaku = $p->jalur_pengajuan === 'UNOR' ? Peran::VERIFIKATOR_UNOR : Peran::OPERATOR_UK;
        }

        return $u->peran === $pelaku;
    }

    private function periksaSyarat(string $kode, Permohonan $p, ?string $catatan): void
    {
        switch ($kode) {
            case 'T1': case 'T5': case 'T9': case 'T14':
                $kosong = $this->syarat->wajibKosong($p);
                if ($kosong) {
                    throw ValidationException::withMessages([
                        'aksi' => 'Dokumen wajib belum diunggah: '.implode(', ', $kosong).'.',
                    ]);
                }
                if ($kode === 'T9' && $p->dokumen()->where('status_verifikasi', 'PERLU_PERBAIKAN')->exists()) {
                    throw ValidationException::withMessages(['aksi' => 'Ganti dulu dokumen yang ditandai Perlu perbaikan.']);
                }
                if ($kode === 'T14' && ! $p->penugasan()->value('unit_kerja_id')) {
                    throw ValidationException::withMessages(['aksi' => 'Unit Kerja penugasan belum ditetapkan.']);
                }
                break;

            case 'T7':
                $belum = $p->dokumen()->where('status_syarat', 'WAJIB')->where('status_verifikasi', '!=', 'SESUAI')->count();
                $perbaikan = $p->dokumen()->where('status_verifikasi', 'PERLU_PERBAIKAN')->count();
                if ($belum > 0 || $perbaikan > 0) {
                    throw ValidationException::withMessages([
                        'aksi' => 'Semua dokumen wajib harus berstatus Sesuai dan tidak ada yang Perlu perbaikan.',
                    ]);
                }
                break;

            case 'T8':
                $ada = $p->dokumen()->where('status_verifikasi', 'PERLU_PERBAIKAN')->exists();
                if (! $ada && blank($catatan)) {
                    throw ValidationException::withMessages([
                        'catatan' => 'Tandai minimal satu dokumen Perlu perbaikan atau isi catatan.',
                    ]);
                }
                break;

            case 'T12':
                $terakhir = $p->tahap()->reorder('urutan', 'desc')->first();
                if (! $terakhir || $terakhir->status !== StatusTahap::TERBIT) {
                    throw ValidationException::withMessages(['aksi' => 'Tahap K/L terakhir belum berstatus Terbit.']);
                }
                break;

            case 'T13':
                if (! $p->tahap()->where('status', StatusTahap::DITOLAK)->exists()) {
                    throw ValidationException::withMessages(['aksi' => 'Tandai dulu tahap K/L yang ditolak.']);
                }
                break;
        }
    }

    private function terapkanEfek(string $kode, Permohonan $p, User $u, ?string $catatan): void
    {
        $sekarang = now();

        switch ($kode) {
            case 'T1': case 'T14':
                $p->tgl_dikirim ??= $sekarang;
                $p->nomor ??= $this->nomorBaru();
                if ($kode === 'T14') {
                    $p->tgl_disetujui_unor = $p->tgl_dikirim;
                }
                break;

            case 'T3':
                $p->tgl_disetujui_unor = $sekarang;
                break;

            case 'T7':
                $hariIni = $this->kalender->hariIni();
                $p->loadMissing('varian.tahap');
                $p->tgl_lengkap = $hariIni;
                $p->sla_batas = $this->sla->hitungBatas($hariIni, $p->varian->sla_hk);
                $p->tahap()->delete();
                foreach ($p->varian->tahap as $tv) {
                    TahapPermohonan::create([
                        'permohonan_id' => $p->id,
                        'tahap_varian_id' => $tv->id,
                        'urutan' => $tv->urutan,
                        'status' => StatusTahap::BELUM_DIMULAI,
                    ]);
                }
                break;

            case 'T11': case 'T13':
                $p->alasan_tolak = $catatan;
                $p->tgl_selesai = $sekarang;
                break;

            case 'T12':
                $p->tgl_selesai = $sekarang;
                $this->penugasan->terapkanHasilPermohonan($p, $u);
                break;

            case 'T2': case 'T6': case 'T10':
                $p->tgl_selesai = $sekarang;
                break;
        }
    }

    /** Nomor TAWNA/{tahun}/{urut 5 digit} (KF-03.08). Dipanggil di dalam transaksi. */
    private function nomorBaru(): string
    {
        $tahun = CarbonImmutable::now(config('tawna.zona'))->year;
        $awalan = "TAWNA/{$tahun}/";
        $terakhir = Permohonan::where('nomor', 'like', $awalan.'%')->lockForUpdate()->max('nomor');
        $urut = $terakhir ? ((int) substr($terakhir, -5)) + 1 : 1;

        return $awalan.str_pad((string) $urut, 5, '0', STR_PAD_LEFT);
    }
}
