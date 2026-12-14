<?php

namespace Tests\Feature;

use App\Models\HariLibur;
use App\Services\KalenderKerja;
use App\Services\SlaService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** DPPL 6.3, BR-12: SLA dalam hari kerja sejak hari kerja berikutnya setelah Lengkap. */
class KalenderKerjaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tambah_hari_kerja_melewati_akhir_pekan_dan_libur(): void
    {
        HariLibur::create(['tanggal' => '2026-12-25', 'keterangan' => 'Natal']);
        KalenderKerja::lupakanCache();
        $k = app(KalenderKerja::class);

        // Kamis 24 Des 2026 + 1 HK: Jumat 25 libur, Sabtu-Minggu → Senin 28 Des.
        $this->assertSame('2026-12-28', $k->tambahHariKerja(CarbonImmutable::parse('2026-12-24'), 1)->format('Y-m-d'));
        // Jumat 4 Des + 5 HK → Jumat 11 Des.
        $this->assertSame('2026-12-11', $k->tambahHariKerja(CarbonImmutable::parse('2026-12-04'), 5)->format('Y-m-d'));
    }

    public function test_jumlah_hari_kerja_bertanda(): void
    {
        $k = app(KalenderKerja::class);
        $this->assertSame(5, $k->jumlahHariKerja(CarbonImmutable::parse('2026-12-04'), CarbonImmutable::parse('2026-12-11')));
        $this->assertSame(-5, $k->jumlahHariKerja(CarbonImmutable::parse('2026-12-11'), CarbonImmutable::parse('2026-12-04')));
        $this->assertSame(0, $k->jumlahHariKerja(CarbonImmutable::parse('2026-12-05'), CarbonImmutable::parse('2026-12-06')));
    }

    public function test_indikator_sla(): void
    {
        $s = app(SlaService::class);
        $this->assertSame(SlaService::TERLAMBAT, $s->indikator(-1));
        $this->assertSame(SlaService::MENDEKATI, $s->indikator(2));
        $this->assertSame(SlaService::TEPAT_WAKTU, $s->indikator(3));
    }
}
