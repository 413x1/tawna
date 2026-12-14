<?php

namespace Tests\Feature;

use App\Enums\JenisPermohonan;
use App\Services\PermohonanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Concerns\DataUji;
use Tests\TestCase;

/** Rute, hak akses peran (403), dan cakupan data (404) — KF-01.03, KNF-08, DPPL 7. */
class HttpDanCakupanTest extends TestCase
{
    use DataUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->siapkanData();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get('/dasbor')->assertRedirect('/login');
    }

    public function test_semua_halaman_utama_terbuka_sesuai_peran(): void
    {
        $r = app(PermohonanService::class)->buat($this->uk, $p = $this->penugasan(), JenisPermohonan::BARU);

        foreach (['/dasbor', '/tawna', "/tawna/{$p->tawna_id}", '/permohonan', '/permohonan/baru', "/permohonan/{$r->id}", '/laporan', '/rekap', '/notifikasi', '/profil'] as $url) {
            $this->actingAs($this->uk)->get($url)->assertOk();
        }
        foreach (['/dasbor', '/permohonan?antrian=biro', "/permohonan/{$r->id}", '/admin/audit', '/rekap'] as $url) {
            $this->actingAs($this->biro)->get($url)->assertOk();
        }
        foreach (['/dasbor', '/admin/pengguna', '/admin/matriks', '/admin/varian', '/admin/kalender', '/admin/master/kerja-sama', '/admin/audit'] as $url) {
            $this->actingAs($this->admin)->get($url)->assertOk();
        }
        $this->actingAs($this->pimpinan)->get('/dasbor')->assertOk();
    }

    public function test_detail_permohonan_memuat_aksi_sesuai_peran(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->actingAs($this->uk)->get("/permohonan/{$r->id}")
            ->assertInertia(fn (Assert $page) => $page->component('Permohonan/Show')
                ->where('aksi.0.kode', 'T1')->where('boleh.unggah', true)->etc());
    }

    public function test_peran_tanpa_hak_mendapat_403(): void
    {
        $this->actingAs($this->uk)->get('/admin/pengguna')->assertForbidden();
        $this->actingAs($this->pimpinan)->get('/permohonan/baru')->assertForbidden();
        $this->actingAs($this->admin)->get('/permohonan')->assertForbidden();
    }

    public function test_data_di_luar_cakupan_404(): void
    {
        $p = $this->penugasan();
        $r = $this->buatLengkap($p);
        $berkasId = $r->dokumen()->whereNotNull('berkas_id')->value('berkas_id');

        $this->actingAs($this->ukLain)->get("/permohonan/{$r->id}")->assertNotFound();
        $this->actingAs($this->ukLain)->get("/tawna/{$p->tawna_id}")->assertNotFound();
        $this->actingAs($this->ukLain)->get("/berkas/{$berkasId}")->assertNotFound();
        $this->actingAs($this->admin)->get("/berkas/{$berkasId}")->assertNotFound();

        $this->actingAs($this->uk)->get("/berkas/{$berkasId}")->assertOk();
        $this->actingAs($this->biro)->get("/berkas/{$berkasId}")->assertOk();
        $this->assertDatabaseHas('log_audit', ['aksi' => 'UNDUH_BERKAS', 'entitas_id' => $berkasId]);
    }

    public function test_transisi_lewat_http(): void
    {
        $r = $this->buatLengkap($this->penugasan());
        $this->actingAs($this->uk)->post("/permohonan/{$r->id}/transisi", ['aksi' => 'kirim'])->assertRedirect();
        $this->assertDatabaseHas('permohonan', ['id' => $r->id, 'status' => 'MENUNGGU_UNOR']);

        $this->actingAs($this->unor)->post("/permohonan/{$r->id}/transisi", ['aksi' => 'kembalikan'])
            ->assertSessionHasErrors('catatan');
    }

    public function test_unggah_menolak_tipe_berkas_tidak_sah(): void
    {
        $r = app(PermohonanService::class)->buat($this->uk, $this->penugasan(), JenisPermohonan::BARU);
        $dok = $r->dokumen()->first();
        // Berkas nyata (bukan fake) agar MIME dideteksi dari isi, bukan dari ekstensi.
        $tmp = tempnam(sys_get_temp_dir(), 'tw');
        file_put_contents($tmp, "MZ\x90\x00\x03\x00\x00\x00\x04\x00 bukan pdf ".str_repeat("\x00", 64));
        $exe = new \Illuminate\Http\UploadedFile($tmp, 'virus.pdf', null, null, true);
        $this->actingAs($this->uk)->post("/permohonan/{$r->id}/dokumen/{$dok->id}", ['berkas' => $exe])->assertSessionHasErrors('berkas');
        $this->assertNull($dok->fresh()->berkas_id);
    }

    public function test_cegah_duplikasi_paspor(): void
    {
        $data = ['nama_lengkap' => 'A', 'tgl_lahir' => '1980-01-01', 'kewarganegaraan' => 'JP', 'no_paspor' => 'TK123',
            'jenis_paspor' => 'DINAS', 'paspor_berlaku_sampai' => '2030-01-01'];
        $this->actingAs($this->uk)->post('/tawna', $data)->assertRedirect();
        $this->actingAs($this->uk)->post('/tawna', ['no_paspor' => 'tk 123'] + $data)->assertSessionHasErrors('no_paspor');
    }

    public function test_ekspor_rekap(): void
    {
        $this->sampaiDiprosesKl($this->penugasan());
        $this->actingAs($this->biro)->get('/rekap/ekspor?jenis=permohonan&format=xlsx')->assertOk()->assertDownload();
        $this->actingAs($this->biro)->get('/rekap/ekspor?jenis=tawna&format=pdf')->assertOk()->assertDownload();
    }

    public function test_log_audit_tidak_dapat_diubah(): void
    {
        $this->actingAs($this->uk)->post('/tawna', ['nama_lengkap' => 'A', 'tgl_lahir' => '1980-01-01', 'kewarganegaraan' => 'JP',
            'no_paspor' => 'X1', 'jenis_paspor' => 'DINAS', 'paspor_berlaku_sampai' => '2030-01-01']);
        $log = \App\Models\LogAudit::where('entitas', 'tawna')->firstOrFail();
        $this->assertSame('***', $log->data_baru['no_paspor'], 'nomor paspor disamarkan di log');
        $this->expectException(\LogicException::class);
        $log->update(['aksi' => 'X']);
    }
}
