<?php

namespace App\Support;

use App\Enums\Peran;
use App\Models\KerjaSama;
use App\Models\Negara;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Models\User;

/** Daftar pilihan untuk formulir, dibatasi cakupan pengguna. */
class Opsi
{
    public static function negara(): array
    {
        return Negara::orderBy('nama')->get(['kode', 'nama'])->map(fn ($n) => ['value' => $n->kode, 'label' => $n->nama])->all();
    }

    public static function unor(?User $u = null): array
    {
        $q = UnitOrganisasi::where('aktif', true)->orderBy('nama');
        if ($u && $u->pengaju()) {
            $q->whereKey($u->unit_organisasi_id ?? $u->unitKerja?->unit_organisasi_id);
        }

        return $q->get(['id', 'nama'])->map(fn ($x) => ['value' => $x->id, 'label' => $x->nama])->all();
    }

    public static function unitKerja(?User $u = null): array
    {
        $q = UnitKerja::where('aktif', true)->with('unitOrganisasi:id,nama')->orderBy('nama');
        if ($u?->peran === Peran::OPERATOR_UK) {
            $q->whereKey($u->unit_kerja_id);
        } elseif ($u?->peran === Peran::VERIFIKATOR_UNOR) {
            $q->where('unit_organisasi_id', $u->unit_organisasi_id);
        }

        return $q->get()->map(fn ($x) => ['value' => $x->id, 'label' => $x->nama, 'unor_id' => $x->unit_organisasi_id,
            'unor' => $x->unitOrganisasi?->nama])->all();
    }

    public static function kerjaSama(?User $u = null): array
    {
        $q = KerjaSama::with('mitra:id,nama')->orderBy('judul');
        if ($u && $u->pengaju()) {
            $q->where('unit_organisasi_id', $u->unit_organisasi_id ?? $u->unitKerja?->unit_organisasi_id);
        }

        return $q->get()->map(fn ($k) => [
            'value' => $k->id,
            'label' => $k->judul.' · '.$k->mitra->nama,
            'skema' => $k->skema,
            'colombo_plan_jica' => $k->colombo_plan_jica,
        ])->all();
    }

    public static function skemaLabel(int $kode): string
    {
        return match ($kode) {
            1 => 'G2G paspor dinas',
            2 => 'G2G Colombo Plan-JICA',
            3 => 'G2G paspor umum',
            4 => 'B2G paspor umum',
        };
    }

    public static function instansiLabel(string $kode): string
    {
        return match ($kode) {
            'KEMENSETNEG' => 'Kemensetneg',
            'KEMNAKER' => 'Kemnaker',
            'KEMENLU' => 'Kemenlu',
            'KEMENIMIPAS' => 'Kemenimipas',
            default => $kode,
        };
    }
}
