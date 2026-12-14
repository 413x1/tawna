<?php

namespace Tests\Concerns;

use App\Enums\JenisPermohonan;
use App\Enums\Peran;
use App\Models\KerjaSama;
use App\Models\Mitra;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\Tawna;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Services\PermohonanService;
use App\Services\TahapKlService;
use App\Services\WorkflowService;
use Database\Seeders\ReferensiSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

trait DataUji
{
    protected User $uk;

    protected User $ukLain;

    protected User $unor;

    protected User $biro;

    protected User $pimpinan;

    protected User $admin;

    protected UnitKerja $unitKerja;

    protected function siapkanData(): void
    {
        Storage::fake('berkas_lokal');
        $this->seed(ReferensiSeeder::class);

        $unor = UnitOrganisasi::create(['kode' => 'SDA', 'nama' => 'Ditjen SDA']);
        $unorLain = UnitOrganisasi::create(['kode' => 'BM', 'nama' => 'Ditjen Bina Marga']);
        $this->unitKerja = UnitKerja::create(['unit_organisasi_id' => $unor->id, 'kode' => 'UK1', 'nama' => 'BBWS Uji']);
        $ukLain = UnitKerja::create(['unit_organisasi_id' => $unorLain->id, 'kode' => 'UK2', 'nama' => 'BBPJN Uji']);

        $buat = fn ($email, Peran $peran, $unorId = null, $ukId = null) => User::create([
            'nama' => $email, 'email' => $email, 'peran' => $peran, 'password_hash' => 'RahasiaUji12345',
            'unit_organisasi_id' => $unorId, 'unit_kerja_id' => $ukId, 'aktif' => true,
        ]);
        $this->uk = $buat('uk@uji.test', Peran::OPERATOR_UK, $unor->id, $this->unitKerja->id);
        $this->ukLain = $buat('uk2@uji.test', Peran::OPERATOR_UK, $unorLain->id, $ukLain->id);
        $this->unor = $buat('unor@uji.test', Peran::VERIFIKATOR_UNOR, $unor->id);
        $this->biro = $buat('biro@uji.test', Peran::OPERATOR_BIRO);
        $this->pimpinan = $buat('pimpinan@uji.test', Peran::PIMPINAN);
        $this->admin = $buat('admin@uji.test', Peran::ADMIN);
    }

    protected function penugasan(string $skema = 'G2G', bool $jica = false, string $paspor = 'DINAS', string $status = 'DRAF'): Penugasan
    {
        static $n = 0;
        $n++;
        $mitra = Mitra::firstOrCreate(['nama' => 'Mitra Uji'], ['jenis' => 'LEMBAGA', 'negara_kode' => 'JP']);
        $ks = KerjaSama::create(['mitra_id' => $mitra->id, 'unit_organisasi_id' => $this->unitKerja->unit_organisasi_id,
            'judul' => "KS {$n}", 'skema' => $skema, 'colombo_plan_jica' => $jica]);
        $t = Tawna::create(['nama_lengkap' => "TAWNA {$n}", 'tgl_lahir' => '1980-01-01', 'kewarganegaraan' => 'JP',
            'no_paspor' => "P{$n}000", 'no_paspor_hash' => Tawna::hashPaspor("P{$n}000"), 'jenis_paspor' => $paspor,
            'paspor_berlaku_sampai' => '2035-01-01', 'created_by' => $this->uk->id]);

        return Penugasan::create(['tawna_id' => $t->id, 'kerja_sama_id' => $ks->id, 'unit_kerja_id' => $this->unitKerja->id,
            'jabatan' => 'Ahli', 'tgl_mulai' => '2026-01-01', 'tgl_selesai' => '2026-12-31', 'status' => $status]);
    }

    protected function pdf(string $nama = 'dok.pdf'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nama, "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF");
    }

    protected function buatLengkap(Penugasan $p, ?User $oleh = null, JenisPermohonan $jenis = JenisPermohonan::BARU): Permohonan
    {
        $oleh ??= $this->uk;
        $svc = app(PermohonanService::class);
        $r = $svc->buat($oleh, $p, $jenis);
        foreach ($r->dokumen()->where('status_syarat', 'WAJIB')->whereNull('berkas_id')->get() as $d) {
            $svc->unggahDokumen($r, $d, $this->pdf(), $oleh);
        }

        return $r->fresh();
    }

    /** Bawa permohonan jalur Unit Kerja sampai Diproses K/L. */
    protected function sampaiDiprosesKl(Penugasan $p): Permohonan
    {
        $wf = app(WorkflowService::class);
        $r = $this->buatLengkap($p);
        $wf->jalankan($r, 'kirim', $this->uk);
        $wf->jalankan($r, 'setujui', $this->unor);
        foreach ($r->dokumen()->whereNotNull('berkas_id')->get() as $d) {
            app(PermohonanService::class)->verifikasiDokumen($r, $d, 'SESUAI', null, $this->biro);
        }
        $wf->jalankan($r, 'lengkap', $this->biro);

        return $r->fresh();
    }

    protected function terbitkanSemuaTahap(Permohonan $r): void
    {
        foreach ($r->tahap()->get() as $t) {
            app(TahapKlService::class)->catat($r->fresh(), $t, [
                'status' => 'TERBIT', 'tgl_ajuan' => '2026-12-01', 'tgl_terbit' => '2026-12-05', 'no_dokumen' => "N-{$t->urutan}",
                'berlaku_mulai' => '2027-01-01', 'berlaku_sampai' => '2027-12-31',
            ], $this->biro, $this->pdf());
        }
    }
}
