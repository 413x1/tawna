<?php

namespace App\Services;

use App\Enums\Peran;
use App\Models\Laporan;
use App\Models\Penugasan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Laporan perkembangan TAWNA dan laporan evaluasi Unit Kerja (F-09, BR-13).
 */
class LaporanService
{
    public function __construct(private BerkasService $berkas, private NotifikasiService $notif) {}

    public function simpan(Penugasan $penugasan, array $data, UploadedFile $file, User $u): Laporan
    {
        if (! $u->adalah(Peran::OPERATOR_UK)) {
            abort(403, 'Laporan diunggah oleh Operator Unit Kerja.');
        }
        if ($data['jenis'] === 'EVALUASI' && ($data['rekomendasi'] ?? null) === 'LANJUT' && blank($data['justifikasi_perpanjangan'] ?? null)) {
            throw ValidationException::withMessages(['justifikasi_perpanjangan' => 'Justifikasi wajib diisi bila merekomendasikan perpanjangan.']);
        }

        return DB::transaction(function () use ($penugasan, $data, $file, $u) {
            $laporan = Laporan::create(collect($data)->only([
                'jenis', 'periode_mulai', 'periode_selesai', 'ringkasan_tugas', 'capaian', 'perkembangan_proyek',
                'alih_pengetahuan', 'saran', 'rekomendasi', 'justifikasi_perpanjangan', 'tgl_pengesahan',
            ])->all() + [
                'penugasan_id' => $penugasan->id,
                'berkas_id' => $this->berkas->simpan($file, $u)->id,
                'created_by' => $u->id,
            ]);

            if ($laporan->jenis === 'EVALUASI') {
                $penugasan->loadMissing('unitKerja', 'tawna');
                // Kepada pimpinan Unor, tembusan Kepala Biro PAKLN (KF-09.03).
                $this->notif->kirim(
                    $this->notif->verifikatorUnor($penugasan->unitKerja->unit_organisasi_id)->merge($this->notif->operatorBiro()),
                    'Laporan evaluasi '.$penugasan->tawna->nama_lengkap,
                    'Unit Kerja '.$penugasan->unitKerja->nama.' mengirim laporan evaluasi tahunan dengan rekomendasi '
                        .($laporan->rekomendasi === 'LANJUT' ? 'perpanjangan' : 'pengakhiran').'.',
                    '/laporan?penugasan='.$penugasan->id,
                    $u->id,
                );
            }

            return $laporan;
        });
    }

    public function terima(Laporan $laporan, User $u): void
    {
        if (! $u->adalah(Peran::VERIFIKATOR_UNOR)) {
            abort(403);
        }
        if ($laporan->jenis !== 'EVALUASI') {
            throw ValidationException::withMessages(['laporan' => 'Hanya laporan evaluasi yang diterima Unor.']);
        }
        $laporan->update(['diterima_unor_at' => now(), 'diterima_oleh' => $u->id]);
    }
}
