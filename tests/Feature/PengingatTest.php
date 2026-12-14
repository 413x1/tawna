<?php

namespace Tests\Feature;

use App\Enums\StatusPenugasan;
use App\Models\Notifikasi;
use App\Services\PengingatService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\DataUji;
use Tests\TestCase;

/** DPPL 6.4 / flowchart pengingat (KF-07.04, KF-07.05). */
class PengingatTest extends TestCase
{
    use DataUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
    }

    public function test_pengingat_masa_tugas_sekali_per_ambang(): void
    {
        $p = $this->penugasan(status: 'AKTIF'); // selesai 2026-12-31
        $svc = app(PengingatService::class);

        $this->assertSame(0, $svc->jalankan(CarbonImmutable::parse('2026-09-01'))['masa_tugas']); // 121 hari
        $this->assertSame(1, $svc->jalankan(CarbonImmutable::parse('2026-10-05'))['masa_tugas']); // 87 hari → H-90
        $this->assertSame(0, $svc->jalankan(CarbonImmutable::parse('2026-10-06'))['masa_tugas']); // sudah terkirim
        $this->assertSame(1, $svc->jalankan(CarbonImmutable::parse('2026-12-10'))['masa_tugas']); // 21 hari → H-60 & H-30 sekaligus dicatat
        $this->assertSame(0, $svc->jalankan(CarbonImmutable::parse('2026-12-11'))['masa_tugas']);

        $penerima = Notifikasi::pluck('pengguna_id')->unique()->sort()->values()->all();
        $this->assertEqualsCanonicalizing([$this->uk->id, $this->unor->id, $this->biro->id], $penerima);
    }

    public function test_penugasan_lewat_tanpa_tindak_lanjut_ditandai_berakhir(): void
    {
        $p = $this->penugasan(status: 'AKTIF');
        $hasil = app(PengingatService::class)->jalankan(CarbonImmutable::parse('2027-01-02'));
        $this->assertSame(1, $hasil['berakhir']);
        $this->assertSame(StatusPenugasan::BERAKHIR, $p->fresh()->status);
    }

    public function test_perintah_artisan_berjalan(): void
    {
        $this->artisan('tawna:pengingat')->assertSuccessful();
    }
}
