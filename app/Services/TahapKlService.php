<?php

namespace App\Services;

use App\Enums\Peran;
use App\Enums\StatusPermohonan;
use App\Enums\StatusTahap;
use App\Models\Berkas;
use App\Models\Permohonan;
use App\Models\TahapPermohonan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pencatatan tahap K/L oleh Operator Biro (F-06, BR-04).
 */
class TahapKlService
{
    public function __construct(private BerkasService $berkas) {}

    public function catat(Permohonan $p, TahapPermohonan $t, array $data, User $u, ?UploadedFile $file = null): TahapPermohonan
    {
        if (! $u->adalah(Peran::OPERATOR_BIRO)) {
            abort(403);
        }
        if ($p->status !== StatusPermohonan::DIPROSES_KL) {
            throw ValidationException::withMessages(['status' => 'Tahap K/L hanya dapat dicatat saat permohonan Diproses K/L.']);
        }

        $status = StatusTahap::from($data['status']);

        // KF-06.03: tahap ke-n hanya dapat dimulai bila tahap ke-(n-1) Terbit.
        if ($status !== StatusTahap::BELUM_DIMULAI && $t->urutan > 1) {
            $sebelum = $p->tahap()->where('urutan', $t->urutan - 1)->first();
            if ($sebelum && $sebelum->status !== StatusTahap::TERBIT) {
                throw ValidationException::withMessages(['status' => "Tahap {$sebelum->urutan} belum Terbit."]);
            }
        }
        // Tahap tidak boleh mundur dari Terbit bila tahap berikutnya sudah berjalan.
        if ($status !== StatusTahap::TERBIT) {
            $berikut = $p->tahap()->where('urutan', $t->urutan + 1)->first();
            if ($berikut && $berikut->status !== StatusTahap::BELUM_DIMULAI) {
                throw ValidationException::withMessages(['status' => 'Tahap berikutnya sudah berjalan; status tahap ini tidak dapat diubah.']);
            }
        }

        $wajib = match ($status) {
            StatusTahap::DIAJUKAN => ['tgl_ajuan' => 'Tanggal ajuan'],
            StatusTahap::TERBIT => ['tgl_ajuan' => 'Tanggal ajuan', 'tgl_terbit' => 'Tanggal terbit', 'no_dokumen' => 'Nomor dokumen'],
            StatusTahap::DITOLAK => ['catatan' => 'Catatan penolakan'],
            default => [],
        };
        $galat = [];
        foreach ($wajib as $k => $label) {
            if (blank($data[$k] ?? $t->{$k})) {
                $galat[$k] = "{$label} wajib diisi.";
            }
        }
        if ($status === StatusTahap::TERBIT && ! $file && ! $t->berkas_id) {
            $galat['berkas'] = 'Berkas hasil wajib diunggah.';
        }
        if (! empty($data['tgl_terbit']) && ! empty($data['tgl_ajuan']) && $data['tgl_terbit'] < $data['tgl_ajuan']) {
            $galat['tgl_terbit'] = 'Tanggal terbit tidak boleh sebelum tanggal ajuan.';
        }
        if (! empty($data['berlaku_sampai']) && ! empty($data['berlaku_mulai']) && $data['berlaku_sampai'] < $data['berlaku_mulai']) {
            $galat['berlaku_sampai'] = 'Masa berlaku tidak valid.';
        }
        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        return DB::transaction(function () use ($t, $data, $status, $u, $file) {
            $isian = collect($data)->only(['tgl_ajuan', 'no_registrasi', 'tgl_terbit', 'no_dokumen',
                'berlaku_mulai', 'berlaku_sampai', 'catatan'])->all();
            if ($file) {
                $isian['berkas_id'] = $this->berkas->simpan($file, $u, $t->berkas_id ? Berkas::find($t->berkas_id) : null)->id;
            }
            $t->update($isian + ['status' => $status, 'updated_by' => $u->id]);

            return $t;
        });
    }
}
