<?php

namespace App\Services;

use App\Enums\JenisPermohonan;
use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Models\Berkas;
use App\Models\DokumenPermohonan;
use App\Models\Laporan;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pembuatan permohonan dan pengelolaan dokumennya (F-03).
 */
class PermohonanService
{
    public function __construct(
        private VarianResolver $varian,
        private SyaratDokumenService $syarat,
        private BerkasService $berkas,
    ) {}

    public function buat(User $u, Penugasan $penugasan, JenisPermohonan $jenis, bool $sudahKeluar = false): Permohonan
    {
        if (! $u->pengaju()) {
            throw ValidationException::withMessages(['jenis' => 'Hanya Operator Unit Kerja atau Verifikator Unor yang dapat membuat permohonan.']);
        }

        $this->validasiPenugasan($penugasan, $jenis);

        return DB::transaction(function () use ($u, $penugasan, $jenis, $sudahKeluar) {
            $p = Permohonan::create([
                'penugasan_id' => $penugasan->id,
                'varian_kode' => $this->varian->untukPenugasan($penugasan, $jenis),
                'status' => StatusPermohonan::DRAF,
                'jalur_pengajuan' => $u->peran === Peran::VERIFIKATOR_UNOR ? 'UNOR' : 'UNIT_KERJA',
                'sudah_keluar_indonesia' => $jenis === JenisPermohonan::EPO && $sudahKeluar,
                'created_by' => $u->id,
            ]);
            $this->syarat->siapkan($p);

            return $p;
        });
    }

    /** KF-03.05, KF-03.06, BR-06, BR-16. */
    public function validasiPenugasan(Penugasan $penugasan, JenisPermohonan $jenis): void
    {
        $status = $penugasan->status;
        $galat = match (true) {
            $jenis === JenisPermohonan::BARU && $status !== StatusPenugasan::DRAF
                => 'Permohonan Baru hanya untuk penugasan berstatus Draf (belum memiliki izin).',
            $jenis === JenisPermohonan::PERPANJANGAN && $status !== StatusPenugasan::AKTIF
                => 'Permohonan Perpanjangan hanya untuk penugasan berstatus Aktif.',
            $jenis === JenisPermohonan::EPO && ! in_array($status, [StatusPenugasan::AKTIF, StatusPenugasan::BERAKHIR], true)
                => 'Permohonan EPO hanya untuk penugasan Aktif atau Berakhir.',
            default => null,
        };
        if ($galat) {
            throw ValidationException::withMessages(['penugasan_id' => $galat]);
        }

        if ($penugasan->permohonanBerjalan()->exists()) {
            throw ValidationException::withMessages(['penugasan_id' => 'Penugasan ini masih memiliki permohonan yang berjalan.']);
        }

        if ($jenis === JenisPermohonan::PERPANJANGAN) {
            $ada = Laporan::where('penugasan_id', $penugasan->id)
                ->where('jenis', 'EVALUASI')
                ->where('rekomendasi', 'LANJUT')
                ->whereNotNull('justifikasi_perpanjangan')
                ->exists();
            if (! $ada) {
                throw ValidationException::withMessages(['jenis' => 'Perpanjangan mensyaratkan laporan evaluasi Unit Kerja dengan rekomendasi lanjut dan justifikasi (BR-06).']);
            }
        }
    }

    /** Unggah atau ganti dokumen; versi lama tetap tersimpan (KF-04.02). */
    public function unggahDokumen(Permohonan $p, DokumenPermohonan $dok, UploadedFile $file, User $u): DokumenPermohonan
    {
        $this->pastikanPengajuDapatMengubah($p, $u);

        return DB::transaction(function () use ($dok, $file, $u) {
            $sebelumnya = $dok->berkas_id ? Berkas::find($dok->berkas_id) : null;
            $b = $this->berkas->simpan($file, $u, $sebelumnya);
            $dok->update([
                'berkas_id' => $b->id,
                // Dokumen yang diganti diverifikasi ulang.
                'status_verifikasi' => 'BELUM',
                'diverifikasi_oleh' => null,
                'diverifikasi_at' => null,
            ]);

            return $dok;
        });
    }

    public function ubahSudahKeluar(Permohonan $p, bool $nilai, User $u): void
    {
        $this->pastikanPengajuDapatMengubah($p, $u);
        $p->update(['sudah_keluar_indonesia' => $nilai, 'updated_by' => $u->id]);
        $this->syarat->sesuaikanBoardingPass($p);
    }

    /** Biro menandai dokumen Sesuai / Perlu Perbaikan (KF-05.03). */
    public function verifikasiDokumen(Permohonan $p, DokumenPermohonan $dok, string $hasil, ?string $catatan, User $u): void
    {
        if (! $u->adalah(Peran::OPERATOR_BIRO)) {
            abort(403);
        }
        if ($p->status !== StatusPermohonan::MENUNGGU_VERIFIKASI) {
            throw ValidationException::withMessages(['hasil' => 'Dokumen hanya dapat diverifikasi saat permohonan Menunggu verifikasi.']);
        }
        if (! $dok->berkas_id) {
            throw ValidationException::withMessages(['hasil' => 'Dokumen belum diunggah.']);
        }
        if ($hasil === 'PERLU_PERBAIKAN' && blank($catatan)) {
            throw ValidationException::withMessages(['catatan' => 'Catatan wajib diisi untuk dokumen yang perlu perbaikan.']);
        }

        $dok->update([
            'status_verifikasi' => $hasil,
            'catatan_verifikasi' => $catatan,
            'diverifikasi_oleh' => $u->id,
            'diverifikasi_at' => now(),
        ]);
    }

    public function pastikanPengajuDapatMengubah(Permohonan $p, User $u): void
    {
        if (! $p->status->dapatDiubahPengaju()) {
            throw ValidationException::withMessages(['berkas' => 'Dokumen tidak dapat diubah pada status '.$p->status->label().'.']);
        }
        $peranPengaju = $p->jalur_pengajuan === 'UNOR' ? Peran::VERIFIKATOR_UNOR : Peran::OPERATOR_UK;
        // Draf/kembalian Unor dari jalur Unit Kerja hanya diubah Operator UK; jalur Unor oleh Verifikator Unor.
        if ($u->peran !== $peranPengaju) {
            abort(403, 'Hanya pengaju permohonan yang dapat mengubah dokumen.');
        }
    }
}
