<?php

namespace App\Services;

use App\Enums\JenisPermohonan;
use App\Models\Penugasan;

/**
 * Penentuan varian A.1 sampai C.4 (DPPL 6.1, KF-03.02, BR-03).
 */
class VarianResolver
{
    public function tentukan(JenisPermohonan $jenis, string $skema, bool $colomboJica, string $jenisPaspor): string
    {
        $angka = match (true) {
            $skema === 'B2G' => 4,
            $colomboJica => 2,          // paspor dinas atau umum, tetap Kemenlu
            $jenisPaspor === 'DINAS' => 1,
            default => 3,
        };

        return $jenis->huruf().'.'.$angka;
    }

    public function untukPenugasan(Penugasan $p, JenisPermohonan $jenis): string
    {
        $p->loadMissing('kerjaSama', 'tawna');

        return $this->tentukan($jenis, $p->kerjaSama->skema, (bool) $p->kerjaSama->colombo_plan_jica, $p->tawna->jenis_paspor);
    }
}
