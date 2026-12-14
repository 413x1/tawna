<?php

namespace App\Services;

use App\Enums\StatusPermohonan;
use App\Models\Permohonan;
use App\Models\TahapPermohonan;
use Carbon\CarbonImmutable;

/**
 * Batas dan indikator SLA (KF-07.01 sampai KF-07.03, BR-12).
 */
class SlaService
{
    public const TEPAT_WAKTU = 'TEPAT_WAKTU';

    public const MENDEKATI = 'MENDEKATI';

    public const TERLAMBAT = 'TERLAMBAT';

    public function __construct(private KalenderKerja $kalender) {}

    public function hitungBatas(CarbonImmutable $tglLengkap, int $slaHk): CarbonImmutable
    {
        return $this->kalender->tambahHariKerja($tglLengkap, $slaHk);
    }

    /**
     * Ringkasan SLA permohonan. Untuk permohonan selesai, diukur sampai tanggal selesai.
     *
     * @return array{mulai: bool, sla_hk: int, terpakai: int, sisa: int, indikator: ?string, batas: ?string}|null
     */
    public function ringkasan(Permohonan $p): ?array
    {
        $slaHk = (int) ($p->varian?->sla_hk ?? 0);
        if (! $p->tgl_lengkap) {
            return ['mulai' => false, 'sla_hk' => $slaHk, 'terpakai' => 0, 'sisa' => $slaHk, 'indikator' => null, 'batas' => null];
        }

        $akhir = $p->status->final() && $p->tgl_selesai
            ? CarbonImmutable::parse($p->tgl_selesai)->setTimezone(config('tawna.zona'))
            : $this->kalender->hariIni();
        $terpakai = max(0, $this->kalender->jumlahHariKerja($p->tgl_lengkap, $akhir));
        $sisa = $slaHk - $terpakai;

        return [
            'mulai' => true,
            'sla_hk' => $slaHk,
            'terpakai' => $terpakai,
            'sisa' => $sisa,
            'indikator' => $this->indikator($sisa),
            'batas' => $p->sla_batas?->format('Y-m-d'),
            'selesai' => $p->status === StatusPermohonan::SELESAI,
        ];
    }

    public function indikator(int $sisa): string
    {
        return match (true) {
            $sisa < 0 => self::TERLAMBAT,
            $sisa < config('tawna.sla_mendekati_hk') => self::MENDEKATI,
            default => self::TEPAT_WAKTU,
        };
    }

    /** Durasi HK satu tahap K/L (KF-07.03). */
    public function durasiTahap(TahapPermohonan $t): ?int
    {
        if (! $t->tgl_ajuan) {
            return null;
        }
        $akhir = $t->tgl_terbit ?? $this->kalender->hariIni();

        return max(0, $this->kalender->jumlahHariKerja($t->tgl_ajuan, $akhir));
    }
}
