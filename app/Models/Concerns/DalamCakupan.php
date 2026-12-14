<?php

namespace App\Models\Concerns;

use App\Enums\Peran;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Pembatasan data sesuai cakupan unit pengguna (KF-01.03).
 * Model yang memakai trait ini mendefinisikan relasi menuju penugasan lewat cakupanRelasi().
 */
trait DalamCakupan
{
    public function scopeDalamCakupan(Builder $q, User $u): Builder
    {
        $peran = $u->peran;
        if (! in_array($peran, [Peran::OPERATOR_UK, Peran::VERIFIKATOR_UNOR], true)) {
            return $q;
        }

        $relasi = $this->cakupanRelasi();
        $filter = function (Builder $p) use ($u, $peran) {
            if ($peran === Peran::OPERATOR_UK) {
                $p->where('unit_kerja_id', $u->unit_kerja_id);
            } else {
                $p->whereHas('unitKerja', fn ($k) => $k->where('unit_organisasi_id', $u->unit_organisasi_id));
            }
        };

        return $relasi === null ? $q->where($filter) : $q->whereHas($relasi, $filter);
    }

    /** Nama relasi (dot) ke penugasan; null bila model ini adalah penugasan. */
    abstract protected function cakupanRelasi(): ?string;
}
