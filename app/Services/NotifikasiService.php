<?php

namespace App\Services;

use App\Enums\Peran;
use App\Jobs\KirimSurelNotifikasi;
use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Notifikasi di aplikasi dan surel (F-08). Surel dikirim lewat antrean (D5).
 */
class NotifikasiService
{
    /** @param iterable<User> $penerima */
    public function kirim(iterable $penerima, string $judul, string $isi, ?string $tautan = null, ?int $kecuali = null): int
    {
        $n = 0;
        foreach (collect($penerima)->unique('id') as $u) {
            if (! $u->aktif || $u->id === $kecuali) {
                continue;
            }
            $notif = Notifikasi::create([
                'pengguna_id' => $u->id,
                'judul' => $judul,
                'isi' => $isi,
                'tautan' => $tautan,
            ]);
            KirimSurelNotifikasi::dispatch($notif->id);
            $n++;
        }

        return $n;
    }

    public function operatorUk(int $unitKerjaId): Collection
    {
        return User::where('peran', Peran::OPERATOR_UK)->where('unit_kerja_id', $unitKerjaId)->where('aktif', true)->get();
    }

    public function verifikatorUnor(int $unorId): Collection
    {
        return User::where('peran', Peran::VERIFIKATOR_UNOR)->where('unit_organisasi_id', $unorId)->where('aktif', true)->get();
    }

    public function operatorBiro(): Collection
    {
        return User::where('peran', Peran::OPERATOR_BIRO)->where('aktif', true)->get();
    }
}
