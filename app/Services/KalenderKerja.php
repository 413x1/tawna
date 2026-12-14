<?php

namespace App\Services;

use App\Models\HariLibur;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;

/**
 * Perhitungan hari kerja (DPPL 6.3): tidak termasuk Sabtu, Minggu, libur nasional, dan cuti bersama.
 */
class KalenderKerja
{
    public const CACHE_KEY = 'tawna.hari_libur';

    private ?array $libur = null;

    public static function lupakanCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public function hariIni(): CarbonImmutable
    {
        return CarbonImmutable::now(config('tawna.zona'))->startOfDay();
    }

    public function hariKerja(CarbonInterface $t): bool
    {
        if ($t->isWeekend()) {
            return false;
        }

        return ! isset($this->daftarLibur()[$t->format('Y-m-d')]);
    }

    /** Hari pertama dihitung sejak hari kerja berikutnya setelah tanggal mulai. */
    public function tambahHariKerja(CarbonInterface $mulai, int $n): CarbonImmutable
    {
        $t = CarbonImmutable::parse($mulai->format('Y-m-d'));
        $hitung = 0;
        while ($hitung < $n) {
            $t = $t->addDay();
            if ($this->hariKerja($t)) {
                $hitung++;
            }
        }

        return $t;
    }

    /**
     * Jumlah hari kerja dalam rentang (dari, sampai]. Negatif bila sampai < dari.
     */
    public function jumlahHariKerja(CarbonInterface $dari, CarbonInterface $sampai): int
    {
        $a = CarbonImmutable::parse($dari->format('Y-m-d'));
        $b = CarbonImmutable::parse($sampai->format('Y-m-d'));
        if ($a->equalTo($b)) {
            return 0;
        }
        $tanda = 1;
        if ($b->lessThan($a)) {
            [$a, $b] = [$b, $a];
            $tanda = -1;
        }
        $n = 0;
        for ($t = $a->addDay(); $t->lessThanOrEqualTo($b); $t = $t->addDay()) {
            if ($this->hariKerja($t)) {
                $n++;
            }
        }

        return $n * $tanda;
    }

    private function daftarLibur(): array
    {
        return $this->libur ??= Cache::rememberForever(self::CACHE_KEY, fn () => HariLibur::query()
            ->pluck('tanggal')
            ->mapWithKeys(fn ($t) => [substr((string) $t, 0, 10) => true])
            ->all());
    }
}
