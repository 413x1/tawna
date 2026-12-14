<?php

namespace Tests\Feature;

use App\Enums\JenisPermohonan;
use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Events\PermohonanStatusChanged;
use App\Models\Izin;
use App\Models\Laporan;
use App\Models\Notifikasi;
use App\Models\Penugasan;
use App\Models\RiwayatStatus;
use App\Services\PermohonanService;
use App\Services\TahapKlService;
use App\Services\WorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Concerns\DataUji;
use Tests\TestCase;

/** Alur status T1 sampai T14 (DPPL bagian 5) dan aturan bisnis terkait. */
class AlurPermohonanTest extends TestCase
{
    use DataUji, RefreshDatabase;

    private WorkflowService $wf;

    protected function setUp(): void
    {
        parent::setUp();
        $this->siapkanData();
        $this->wf = app(WorkflowService::class);
    }

    public function test_daftar_dokumen_sesuai_matriks_varian(): void
    {
        $r = app(PermohonanService::class)->buat($this->uk, $this->penugasan('G2G', true), JenisPermohonan::BARU);
        $this->assertSame('A.2', $r->varian_kode);
        $this->assertSame(12, $r->dokumen()->where('status_syarat', 'WAJIB')->count()); // termasuk Form A1/B1 Colombo Plan
        $this->assertSame('UNIT_KERJA', $r->jalur_pengajuan);
    }

    public function test_kirim_ditolak_bila_dokumen_wajib_kosong(): void
    {
        $r = app(PermohonanService::class)->buat($this->uk, $this->penugasan(), JenisPermohonan::BARU);
        $this->expectException(ValidationException::class);
        $this->wf->jalankan($r, 'kirim', $this->uk);
    }

    public function test_alur_lengkap_jalur_unit_kerja_sampai_selesai(): void
    {
        $p = $this->penugasan('G2G', false, 'DINAS');
        $r = $this->buatLengkap($p);

        $this->wf->jalankan($r, 'kirim', $this->uk);                       // T1
        $this->assertSame(StatusPermohonan::MENUNGGU_UNOR, $r->status);
        $this->assertMatchesRegularExpression('#^TAWNA/\d{4}/00001$#', $r->nomor);
        $this->assertTrue(Notifikasi::where('pengguna_id', $this->unor->id)->exists());

        $this->wf->jalankan($r, 'setujui', $this->unor);                    // T3
        $this->assertSame(StatusPermohonan::MENUNGGU_VERIFIKASI, $r->status);

        // T7 tidak boleh sebelum semua wajib Sesuai.
        try {
            $this->wf->jalankan($r, 'lengkap', $this->biro);
            $this->fail('T7 seharusnya ditolak');
        } catch (ValidationException) {
        }
        foreach ($r->dokumen()->whereNotNull('berkas_id')->get() as $d) {
            app(PermohonanService::class)->verifikasiDokumen($r, $d, 'SESUAI', null, $this->biro);
        }
        $this->wf->jalankan($r, 'lengkap', $this->biro);                    // T7
        $this->assertSame(StatusPermohonan::DIPROSES_KL, $r->status);
        $this->assertNotNull($r->tgl_lengkap);
        $this->assertNotNull($r->sla_batas);
        $this->assertSame(['SP_SETNEG', 'IZIN_TINGGAL_DINAS', 'RPTKA'], $r->tahap()->with('tahapVarian')->get()->pluck('tahapVarian.jenis_izin')->all());

        $this->terbitkanSemuaTahap($r);
        $this->wf->jalankan($r, 'tutup', $this->biro);                      // T12
        $this->assertSame(StatusPermohonan::SELESAI, $r->status);
        $this->assertSame(StatusPenugasan::AKTIF, $p->fresh()->status);
        $this->assertSame(3, Izin::where('penugasan_id', $p->id)->count());
        $this->assertSame(['T1', 'T3', 'T7', 'T12'], RiwayatStatus::where('permohonan_id', $r->id)->pluck('kode_transisi')->all());
    }

    public function test_jalur_unor_langsung_ke_verifikasi_biro(): void
    {
        $r = $this->buatLengkap($this->penugasan(), $this->unor);
        $this->assertSame('UNOR', $r->jalur_pengajuan);
        $this->wf->jalankan($r, 'kirim', $this->unor);                      // T14
        $this->assertSame(StatusPermohonan::MENUNGGU_VERIFIKASI, $r->status);
        $this->assertNotNull($r->tgl_disetujui_unor);
        $this->assertTrue(Notifikasi::where('pengguna_id', $this->uk->id)->exists(), 'Unit Kerja yang ditugaskan diberi tahu');
    }

    public function test_dikembalikan_biro_lalu_kirim_ulang_tanpa_unor(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->wf->jalankan($r, 'kirim', $this->uk);
        $this->wf->jalankan($r, 'setujui', $this->unor);
        $dok = $r->dokumen()->whereNotNull('berkas_id')->first();
        app(PermohonanService::class)->verifikasiDokumen($r, $dok, 'PERLU_PERBAIKAN', 'Buram', $this->biro);
        $this->wf->jalankan($r, 'kembalikan', $this->biro);                 // T8
        $this->assertSame(StatusPermohonan::DIKEMBALIKAN_BIRO, $r->status);

        try {
            $this->wf->jalankan($r, 'kirim', $this->uk);
            $this->fail('T9 harus menunggu dokumen diganti');
        } catch (ValidationException) {
        }
        app(PermohonanService::class)->unggahDokumen($r, $dok->fresh(), $this->pdf('baru.pdf'), $this->uk);
        $this->assertSame('BELUM', $dok->fresh()->status_verifikasi);
        $this->assertSame(2, $dok->fresh()->berkas->versi(), 'versi lama tetap tersimpan');

        $this->wf->jalankan($r, 'kirim', $this->uk);                        // T9
        $this->assertSame(StatusPermohonan::MENUNGGU_VERIFIKASI, $r->status);
    }

    public function test_peran_yang_salah_ditolak_403(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->wf->jalankan($r, 'kirim', $this->uk);
        $this->expectException(HttpException::class);
        $this->wf->jalankan($r, 'setujui', $this->uk);
    }

    public function test_aksi_tidak_sah_untuk_status_ditolak_422(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->expectException(ValidationException::class);
        $this->wf->jalankan($r, 'tutup', $this->biro);
    }

    public function test_kembalikan_unor_wajib_catatan(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->wf->jalankan($r, 'kirim', $this->uk);
        try {
            $this->wf->jalankan($r, 'kembalikan', $this->unor);
            $this->fail('Catatan wajib');
        } catch (ValidationException) {
        }
        $this->wf->jalankan($r, 'kembalikan', $this->unor, 'Lengkapi KAK');  // T4
        $this->assertSame(StatusPermohonan::DIKEMBALIKAN_UNOR, $r->status);
        $this->wf->jalankan($r, 'kirim', $this->uk);                        // T5
        $this->assertSame(StatusPermohonan::MENUNGGU_UNOR, $r->status);
    }

    public function test_tahap_berikut_hanya_setelah_tahap_sebelumnya_terbit(): void
    {
        $r = $this->sampaiDiprosesKl($this->penugasan());
        $t2 = $r->tahap()->where('urutan', 2)->first();
        $this->expectException(ValidationException::class);
        app(TahapKlService::class)->catat($r, $t2, ['status' => 'DIAJUKAN', 'tgl_ajuan' => '2026-12-01'], $this->biro);
    }

    public function test_satu_permohonan_berjalan_per_penugasan(): void
    {
        $p = $this->penugasan();
        app(PermohonanService::class)->buat($this->uk, $p, JenisPermohonan::BARU);
        $this->expectException(ValidationException::class);
        app(PermohonanService::class)->buat($this->uk, $p, JenisPermohonan::BARU);
    }

    public function test_perpanjangan_butuh_evaluasi_dan_membuat_rantai_penugasan(): void
    {
        $p = $this->penugasan('G2G', false, 'UMUM', 'AKTIF');
        try {
            app(PermohonanService::class)->buat($this->uk, $p, JenisPermohonan::PERPANJANGAN);
            $this->fail('Perpanjangan tanpa evaluasi harus ditolak (BR-06)');
        } catch (ValidationException) {
        }

        $berkas = app(\App\Services\BerkasService::class)->simpan($this->pdf(), $this->uk);
        Laporan::create(['penugasan_id' => $p->id, 'jenis' => 'EVALUASI', 'periode_mulai' => '2026-01-01', 'periode_selesai' => '2026-12-31',
            'rekomendasi' => 'LANJUT', 'justifikasi_perpanjangan' => 'Dibutuhkan', 'berkas_id' => $berkas->id]);

        $r = app(PermohonanService::class)->buat($this->uk, $p, JenisPermohonan::PERPANJANGAN);
        $this->assertSame('B.3', $r->varian_kode);
        $d16 = $r->dokumen()->whereHas('jenisDokumen', fn ($q) => $q->where('kode', 'D16'))->first();
        $this->assertSame($berkas->id, $d16->berkas_id, 'laporan evaluasi tertaut otomatis');

        foreach ($r->dokumen()->where('status_syarat', 'WAJIB')->whereNull('berkas_id')->get() as $d) {
            app(PermohonanService::class)->unggahDokumen($r, $d, $this->pdf(), $this->uk);
        }
        $this->wf->jalankan($r, 'kirim', $this->uk);
        $this->wf->jalankan($r, 'setujui', $this->unor);
        foreach ($r->dokumen()->whereNotNull('berkas_id')->get() as $d) {
            app(PermohonanService::class)->verifikasiDokumen($r, $d, 'SESUAI', null, $this->biro);
        }
        $this->wf->jalankan($r, 'lengkap', $this->biro);
        $this->terbitkanSemuaTahap($r);
        $this->wf->jalankan($r, 'tutup', $this->biro);

        $baru = Penugasan::where('penugasan_sebelumnya_id', $p->id)->first();
        $this->assertNotNull($baru);
        $this->assertSame(StatusPenugasan::AKTIF, $baru->status);
        $this->assertSame('2027-01-01', $baru->tgl_mulai->format('Y-m-d'));
        $this->assertSame(StatusPenugasan::SELESAI, $p->fresh()->status);
        $this->assertSame(3, $baru->izin()->count());
    }

    public function test_epo_menutup_penugasan(): void
    {
        $p = $this->penugasan('B2G', false, 'UMUM', 'AKTIF');
        $r = $this->buatLengkap($p, $this->uk, JenisPermohonan::EPO);
        $this->assertSame('C.4', $r->varian_kode);
        $this->wf->jalankan($r, 'kirim', $this->uk);
        $this->wf->jalankan($r, 'setujui', $this->unor);
        foreach ($r->dokumen()->whereNotNull('berkas_id')->get() as $d) {
            app(PermohonanService::class)->verifikasiDokumen($r, $d, 'SESUAI', null, $this->biro);
        }
        $this->wf->jalankan($r, 'lengkap', $this->biro);
        $this->assertSame(1, $r->tahap()->count(), 'B2G EPO hanya Kemenimipas (BR-02)');
        $this->terbitkanSemuaTahap($r);
        $this->wf->jalankan($r, 'tutup', $this->biro);
        $this->assertSame(StatusPenugasan::SELESAI, $p->fresh()->status);
    }

    public function test_boarding_pass_wajib_hanya_bila_sudah_keluar(): void
    {
        $p = $this->penugasan('G2G', false, 'DINAS', 'AKTIF');
        $r = app(PermohonanService::class)->buat($this->uk, $p, JenisPermohonan::EPO);
        $d22 = fn () => $r->dokumen()->whereHas('jenisDokumen', fn ($q) => $q->where('kode', 'D22'))->first()->status_syarat;
        $this->assertSame('OPSIONAL', $d22());
        app(PermohonanService::class)->ubahSudahKeluar($r, true, $this->uk);
        $this->assertSame('WAJIB', $d22());
    }

    public function test_perubahan_matriks_tidak_mengubah_permohonan_berjalan(): void
    {
        $r = app(PermohonanService::class)->buat($this->uk, $this->penugasan(), JenisPermohonan::BARU);
        $jumlah = $r->dokumen()->where('status_syarat', 'WAJIB')->count();
        \App\Models\SyaratDokumen::where('varian_kode', 'A.1')->update(['status' => 'OPSIONAL']);
        $this->assertSame($jumlah, $r->dokumen()->where('status_syarat', 'WAJIB')->count());
    }

    public function test_event_dipicu_setelah_transisi(): void
    {
        \Illuminate\Support\Facades\Event::fake([PermohonanStatusChanged::class]);
        $r = $this->buatLengkap($this->penugasan());
        $this->wf->jalankan($r, 'kirim', $this->uk);
        \Illuminate\Support\Facades\Event::assertDispatched(PermohonanStatusChanged::class, fn ($e) => $e->kode === 'T1');
    }
}
