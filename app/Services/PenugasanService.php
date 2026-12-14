<?php

namespace App\Services;

use App\Enums\JenisPermohonan;
use App\Enums\StatusPenugasan;
use App\Enums\StatusTahap;
use App\Models\Izin;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\User;

/**
 * Pembaruan penugasan dan register izin saat permohonan ditutup (KF-06.04, BR-16).
 */
class PenugasanService
{
    public function terapkanHasilPermohonan(Permohonan $p, User $u): Penugasan
    {
        $p->loadMissing('varian', 'penugasan', 'tahap.tahapVarian');
        $penugasan = $p->penugasan;
        $jenis = $p->varian->jenis_permohonan;

        $target = match ($jenis) {
            JenisPermohonan::BARU => tap($penugasan)->update(['status' => StatusPenugasan::AKTIF, 'updated_by' => $u->id]),
            JenisPermohonan::PERPANJANGAN => $this->buatPerpanjangan($penugasan, $u),
            JenisPermohonan::EPO => tap($penugasan)->update(['status' => StatusPenugasan::SELESAI, 'updated_by' => $u->id]),
        };
        $target = $target instanceof Penugasan ? $target : $penugasan;

        foreach ($p->tahap as $t) {
            if ($t->status !== StatusTahap::TERBIT) {
                continue;
            }
            Izin::updateOrCreate(['tahap_permohonan_id' => $t->id], [
                'penugasan_id' => $target->id,
                'jenis_izin' => $t->tahapVarian->jenis_izin,
                'nomor' => $t->no_dokumen ?? '-',
                'tgl_terbit' => $t->tgl_terbit,
                'berlaku_mulai' => $t->berlaku_mulai,
                'berlaku_sampai' => $t->berlaku_sampai,
                'berkas_id' => $t->berkas_id,
                'created_by' => $u->id,
            ]);
        }

        return $target;
    }

    /** Penugasan tahun berikutnya, tertaut ke penugasan sebelumnya (rantai perpanjangan, KF-02.04). */
    private function buatPerpanjangan(Penugasan $lama, User $u): Penugasan
    {
        $mulai = $lama->tgl_selesai->copy()->addDay();
        $baru = Penugasan::create([
            'tawna_id' => $lama->tawna_id,
            'kerja_sama_id' => $lama->kerja_sama_id,
            'unit_kerja_id' => $lama->unit_kerja_id,
            'ditugaskan_oleh' => $lama->ditugaskan_oleh,
            'jabatan' => $lama->jabatan,
            'lokasi' => $lama->lokasi,
            'tgl_mulai' => $mulai,
            'tgl_selesai' => $mulai->copy()->addYear()->subDay(),
            'status' => StatusPenugasan::AKTIF,
            'penugasan_sebelumnya_id' => $lama->id,
            'created_by' => $u->id,
        ]);
        $lama->update(['status' => StatusPenugasan::SELESAI, 'updated_by' => $u->id]);

        return $baru;
    }
}
