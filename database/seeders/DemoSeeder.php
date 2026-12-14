<?php

namespace Database\Seeders;

use App\Enums\JenisPermohonan;
use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Models\Izin;
use App\Models\KerjaSama;
use App\Models\Laporan;
use App\Models\Mitra;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\Tawna;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Models\User;
use App\Services\BerkasService;
use App\Services\KalenderKerja;
use App\Services\PermohonanService;
use App\Services\SlaService;
use App\Services\TahapKlService;
use App\Services\WorkflowService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * DATA CONTOH untuk pengembangan dan UAT. Jangan dijalankan di produksi.
 * Semua nama orang, nomor paspor, dan nomor dokumen fiktif.
 */
class DemoSeeder extends Seeder
{
    public const SANDI = 'TawnaDemo2026';

    private array $u = [];

    public function run(): void
    {
        $this->organisasi();
        $this->pengguna();
        $ks = $this->kerjaSama();

        $wf = app(WorkflowService::class);
        $hariIni = app(KalenderKerja::class)->hariIni();

        // 1. Kenji Watanabe: JICA, aktif, sudah ada evaluasi "lanjut" → siap Perpanjangan (B.2).
        $kenji = $this->tawna('Kenji Watanabe', 'JP', 'TK1234567', 'DINAS', '1984-03-12', 'L');
        $p1 = $this->penugasan($kenji, $ks['jica'], 'BBWS-BRANTAS', 'Flood Control Advisor', $hariIni->subMonths(11)->subDays(5));
        $this->selesaikanBaru($p1, $this->u['uk_brantas']);
        $this->laporanEvaluasi($p1, 'LANJUT');

        // 2. Anna Lindqvist: G2G paspor umum (A.3), diproses K/L tahap 2, terlambat SLA.
        $anna = $this->tawna('Anna Lindqvist', 'SE', 'SE7654321', 'UMUM', '1979-07-21', 'P');
        $p2 = $this->penugasan($anna, $ks['belanda'], 'BBWS-BRANTAS', 'Water Resources Specialist', $hariIni->addMonth());
        $r2 = $this->sampaiLengkap($p2, $this->u['uk_brantas']);
        $this->catatTahap($r2, 1, 'B-1123/Setneg/11/2026');
        $t2 = $r2->tahap()->where('urutan', 2)->first();
        app(TahapKlService::class)->catat($r2, $t2, ['status' => 'DIAJUKAN', 'tgl_ajuan' => $hariIni->subDays(20)->format('Y-m-d'), 'no_registrasi' => 'RPTKA-REG-0091'], $this->u['biro']);
        $this->mundurkanSla($r2, 32);

        // 3. Park Ji-ho: B2G (A.4), menunggu verifikasi Biro.
        $park = $this->tawna('Park Ji-ho', 'KR', 'M12345678', 'UMUM', '1988-11-02', 'L');
        $p3 = $this->penugasan($park, $ks['b2g'], 'BPPW-JATENG', 'Senior Urban Engineer', $hariIni->addMonths(2));
        $r3 = $this->buatLengkapiDokumen($p3, $this->u['uk_jateng'], JenisPermohonan::BARU);
        $wf->jalankan($r3, 'kirim', $this->u['uk_jateng']);
        $wf->jalankan($r3, 'setujui', $this->u['unor_ck']);

        // 4. Lukas Meyer: G2G dinas (A.1), dikembalikan Biro karena satu dokumen perlu perbaikan.
        $lukas = $this->tawna('Lukas Meyer', 'DE', 'C01X00T47', 'DINAS', '1975-01-30', 'L');
        $p4 = $this->penugasan($lukas, $ks['korea'], 'BBPJN-JATIMBALI', 'Bridge Engineering Advisor', $hariIni->addMonths(2));
        $r4 = $this->buatLengkapiDokumen($p4, $this->u['uk_bbpjn'], JenisPermohonan::BARU);
        $wf->jalankan($r4, 'kirim', $this->u['uk_bbpjn']);
        $wf->jalankan($r4, 'setujui', $this->u['unor_bm']);
        $svc = app(PermohonanService::class);
        foreach ($r4->dokumen()->with('jenisDokumen')->whereNotNull('berkas_id')->get() as $d) {
            $paspor = $d->jenisDokumen->kode === 'D07';
            $svc->verifikasiDokumen($r4, $d, $paspor ? 'PERLU_PERBAIKAN' : 'SESUAI', $paspor ? 'Paspor terpotong; unggah halaman identitas lengkap.' : null, $this->u['biro']);
        }
        $wf->jalankan($r4, 'kembalikan', $this->u['biro'], 'Mohon perbaiki salinan paspor.');

        // 5. Maria Gonzalez: Bina Marga (A.3), aktif; ITAS berakhir dalam 28 hari tanpa permohonan.
        $maria = $this->tawna('Maria Gonzalez', 'ES', 'PAB123456', 'UMUM', '1982-05-17', 'P');
        $p5 = $this->penugasan($maria, $ks['korea'], 'BBPJN-JATIMBALI', 'Pavement Specialist', $hariIni->subMonths(8));
        $this->selesaikanBaru($p5, $this->u['uk_bbpjn']);
        Izin::where('penugasan_id', $p5->id)->where('jenis_izin', 'ITAS')
            ->update(['berlaku_sampai' => $hariIni->addDays(28)->format('Y-m-d')]);

        // 6. Pieter de Vries: draf permohonan yang diajukan Unor (jalur Unor, T14 nanti).
        $pieter = $this->tawna('Pieter de Vries', 'NL', 'NXR4K8P21', 'DINAS', '1980-09-09', 'L');
        $p6 = $this->penugasan($pieter, $ks['belanda'], 'BBWS-CITARUM', 'Delta Planning Expert', $hariIni->addMonths(3), $this->u['unor_sda']);
        app(PermohonanService::class)->buat($this->u['unor_sda'], $p6, JenisPermohonan::BARU);

        // 7. Hiroshi Sato: JICA paspor umum, menunggu persetujuan Unor.
        $hiroshi = $this->tawna('Hiroshi Sato', 'JP', 'TZ9988776', 'UMUM', '1990-02-14', 'L');
        $p7 = $this->penugasan($hiroshi, $ks['jica'], 'BBWS-BRANTAS', 'Hydrology Expert', $hariIni->addMonths(2));
        $r7 = $this->buatLengkapiDokumen($p7, $this->u['uk_brantas'], JenisPermohonan::BARU);
        $wf->jalankan($r7, 'kirim', $this->u['uk_brantas']);
    }

    private function organisasi(): void
    {
        $unor = [
            'SDA' => 'Direktorat Jenderal Sumber Daya Air',
            'BM' => 'Direktorat Jenderal Bina Marga',
            'CK' => 'Direktorat Jenderal Cipta Karya',
            'BK' => 'Direktorat Jenderal Bina Konstruksi',
            'SETJEN' => 'Sekretariat Jenderal',
        ];
        foreach ($unor as $k => $n) {
            UnitOrganisasi::updateOrCreate(['kode' => $k], ['nama' => $n, 'aktif' => true]);
        }
        $uk = [
            ['BBWS-BRANTAS', 'SDA', 'BBWS Brantas', 'Surabaya, Jawa Timur'],
            ['BBWS-CITARUM', 'SDA', 'BBWS Citarum', 'Bandung, Jawa Barat'],
            ['BBPJN-JATIMBALI', 'BM', 'BBPJN Jawa Timur-Bali', 'Surabaya, Jawa Timur'],
            ['BPPW-JATENG', 'CK', 'BPPW Jawa Tengah', 'Semarang, Jawa Tengah'],
            ['BJK-II', 'BK', 'Balai Jasa Konstruksi Wilayah II', 'Jakarta'],
        ];
        foreach ($uk as [$kode, $unorKode, $nama, $alamat]) {
            UnitKerja::updateOrCreate(['kode' => $kode], [
                'unit_organisasi_id' => UnitOrganisasi::where('kode', $unorKode)->value('id'),
                'nama' => $nama, 'alamat' => $alamat, 'aktif' => true,
            ]);
        }
    }

    private function pengguna(): void
    {
        $unor = fn ($k) => UnitOrganisasi::where('kode', $k)->value('id');
        $uk = fn ($k) => UnitKerja::where('kode', $k)->first();
        $daftar = [
            'admin' => ['admin@tawna.test', 'Sari Widya', Peran::ADMIN, null, null],
            'biro' => ['biro@tawna.test', 'Rina Hapsari', Peran::OPERATOR_BIRO, null, null],
            'pimpinan' => ['pimpinan@tawna.test', 'Kepala Biro PAKLN', Peran::PIMPINAN, $unor('SETJEN'), null],
            'unor_sda' => ['unor.sda@tawna.test', 'Bambang Sutrisno', Peran::VERIFIKATOR_UNOR, $unor('SDA'), null],
            'unor_bm' => ['unor.bm@tawna.test', 'Yuni Kartika', Peran::VERIFIKATOR_UNOR, $unor('BM'), null],
            'unor_ck' => ['unor.ck@tawna.test', 'Arif Rahman', Peran::VERIFIKATOR_UNOR, $unor('CK'), null],
            'uk_brantas' => ['uk.brantas@tawna.test', 'Dewi Lestari', Peran::OPERATOR_UK, null, $uk('BBWS-BRANTAS')],
            'uk_citarum' => ['uk.citarum@tawna.test', 'Galih Pratama', Peran::OPERATOR_UK, null, $uk('BBWS-CITARUM')],
            'uk_bbpjn' => ['uk.bbpjn@tawna.test', 'Nur Aisyah', Peran::OPERATOR_UK, null, $uk('BBPJN-JATIMBALI')],
            'uk_jateng' => ['uk.jateng@tawna.test', 'Teguh Santoso', Peran::OPERATOR_UK, null, $uk('BPPW-JATENG')],
        ];
        foreach ($daftar as $kunci => [$email, $nama, $peran, $unorId, $ukModel]) {
            $this->u[$kunci] = User::updateOrCreate(['email' => $email], [
                'nama' => $nama,
                'peran' => $peran,
                'password_hash' => self::SANDI,
                'unit_organisasi_id' => $ukModel?->unit_organisasi_id ?? $unorId,
                'unit_kerja_id' => $ukModel?->id,
                'aktif' => true,
            ]);
        }
    }

    private function kerjaSama(): array
    {
        $mitra = [
            'jica' => Mitra::firstOrCreate(['nama' => 'Japan International Cooperation Agency (JICA)'], ['jenis' => 'LEMBAGA', 'negara_kode' => 'JP']),
            'korea' => Mitra::firstOrCreate(['nama' => 'Pemerintah Republik Korea'], ['jenis' => 'NEGARA', 'negara_kode' => 'KR']),
            'belanda' => Mitra::firstOrCreate(['nama' => 'Pemerintah Kerajaan Belanda'], ['jenis' => 'NEGARA', 'negara_kode' => 'NL']),
            'b2g' => Mitra::firstOrCreate(['nama' => 'PT Konsultan Infrastruktur Contoh'], ['jenis' => 'BADAN_USAHA', 'negara_kode' => 'KR']),
        ];
        $unor = fn ($k) => UnitOrganisasi::where('kode', $k)->value('id');
        $def = [
            'jica' => ['Project for Flood Management Capacity (contoh)', 'SDA', 'G2G', true],
            'belanda' => ['Integrated Water Resources Programme (contoh)', 'SDA', 'G2G', false],
            'korea' => ['Road Safety and Bridge Program (contoh)', 'BM', 'G2G', false],
            'b2g' => ['Kontrak Konsultansi Kota Cerdas (contoh)', 'CK', 'B2G', false],
        ];
        $hasil = [];
        foreach ($def as $k => [$judul, $u, $skema, $jica]) {
            $hasil[$k] = KerjaSama::firstOrCreate(['judul' => $judul], [
                'mitra_id' => $mitra[$k]->id, 'unit_organisasi_id' => $unor($u), 'skema' => $skema,
                'colombo_plan_jica' => $jica, 'nomor_dokumen' => 'RoD/'.strtoupper($k).'/2026',
                'tgl_mulai' => '2026-01-01', 'tgl_selesai' => '2029-12-31',
            ]);
        }

        return $hasil;
    }

    private function tawna(string $nama, string $negara, string $paspor, string $jenis, string $lahir, string $jk): Tawna
    {
        return Tawna::firstOrCreate(['no_paspor_hash' => Tawna::hashPaspor($paspor), 'kewarganegaraan' => $negara], [
            'nama_lengkap' => $nama, 'jenis_kelamin' => $jk, 'tgl_lahir' => $lahir, 'no_paspor' => $paspor,
            'jenis_paspor' => $jenis, 'paspor_berlaku_sampai' => '2030-06-30', 'pendidikan_terakhir' => 'S2 Teknik Sipil',
            'keahlian' => 'Teknik sipil', 'created_by' => $this->u['uk_brantas']->id,
        ]);
    }

    private function penugasan(Tawna $t, KerjaSama $ks, string $ukKode, string $jabatan, CarbonImmutable $mulai, ?User $penugas = null): Penugasan
    {
        $uk = UnitKerja::where('kode', $ukKode)->first();

        return Penugasan::create([
            'tawna_id' => $t->id, 'kerja_sama_id' => $ks->id, 'unit_kerja_id' => $uk->id, 'jabatan' => $jabatan,
            'lokasi' => $uk->alamat, 'tgl_mulai' => $mulai->format('Y-m-d'), 'tgl_selesai' => $mulai->addYear()->subDay()->format('Y-m-d'),
            'status' => StatusPenugasan::DRAF, 'ditugaskan_oleh' => $penugas?->id,
        ]);
    }

    private function buatLengkapiDokumen(Penugasan $p, User $oleh, JenisPermohonan $jenis): Permohonan
    {
        $svc = app(PermohonanService::class);
        $r = $svc->buat($oleh, $p, $jenis);
        foreach ($r->dokumen()->with('jenisDokumen')->where('status_syarat', 'WAJIB')->whereNull('berkas_id')->get() as $d) {
            $svc->unggahDokumen($r, $d, $this->pdf(strtolower($d->jenisDokumen->kode).'.pdf'), $oleh);
        }

        return $r->fresh();
    }

    private function sampaiLengkap(Penugasan $p, User $oleh): Permohonan
    {
        $wf = app(WorkflowService::class);
        $svc = app(PermohonanService::class);
        $r = $this->buatLengkapiDokumen($p, $oleh, JenisPermohonan::BARU);
        $unor = User::where('peran', Peran::VERIFIKATOR_UNOR)->where('unit_organisasi_id', $p->unitKerja->unit_organisasi_id)->first();
        $wf->jalankan($r, 'kirim', $oleh);
        $wf->jalankan($r, 'setujui', $unor);
        $r->refresh();
        foreach ($r->dokumen()->whereNotNull('berkas_id')->get() as $d) {
            $svc->verifikasiDokumen($r, $d, 'SESUAI', null, $this->u['biro']);
        }
        $wf->jalankan($r, 'lengkap', $this->u['biro']);

        return $r->fresh();
    }

    private function selesaikanBaru(Penugasan $p, User $oleh): Permohonan
    {
        $r = $this->sampaiLengkap($p, $oleh);
        foreach ($r->tahap as $t) {
            $this->catatTahap($r, $t->urutan, sprintf('DOK-%s-%04d', $t->tahapVarian->jenis_izin, $r->id * 10 + $t->urutan));
        }
        app(WorkflowService::class)->jalankan($r, 'tutup', $this->u['biro']);
        $this->mundurkanSla($r->fresh(), 14);

        return $r;
    }

    private function catatTahap(Permohonan $r, int $urutan, string $nomor): void
    {
        $hariIni = app(KalenderKerja::class)->hariIni();
        $t = $r->tahap()->where('urutan', $urutan)->first();
        $p = $r->penugasan;
        app(TahapKlService::class)->catat($r->fresh(), $t, [
            'status' => 'TERBIT',
            'tgl_ajuan' => $hariIni->subDays(10)->format('Y-m-d'),
            'no_registrasi' => 'REG-'.$nomor,
            'tgl_terbit' => $hariIni->subDays(5)->format('Y-m-d'),
            'no_dokumen' => $nomor,
            'berlaku_mulai' => $p->tgl_mulai->format('Y-m-d'),
            'berlaku_sampai' => $p->tgl_selesai->format('Y-m-d'),
        ], $this->u['biro'], $this->pdf('hasil-'.$urutan.'.pdf'));
    }

    /** Geser tanggal lengkap ke belakang n hari kerja agar SLA contoh terlihat berjalan. */
    private function mundurkanSla(Permohonan $r, int $hk): void
    {
        $kal = app(KalenderKerja::class);
        $t = $kal->hariIni();
        for ($i = 0; $i < $hk; $i++) {
            do {
                $t = $t->subDay();
            } while (! $kal->hariKerja($t));
        }
        $r->update(['tgl_lengkap' => $t, 'sla_batas' => app(SlaService::class)->hitungBatas($t, $r->varian->sla_hk)]);
    }

    private function laporanEvaluasi(Penugasan $p, string $rekomendasi): void
    {
        $b = app(BerkasService::class)->simpan($this->pdf('laporan-evaluasi.pdf'), $this->u['uk_brantas']);
        Laporan::create([
            'penugasan_id' => $p->id, 'jenis' => 'EVALUASI',
            'periode_mulai' => $p->tgl_mulai, 'periode_selesai' => $p->tgl_selesai,
            'ringkasan_tugas' => 'Pendampingan teknis pengendalian banjir (contoh).',
            'capaian' => 'Rencana induk pengendalian banjir tersusun (contoh).',
            'perkembangan_proyek' => 'Progres fisik 65% (contoh).',
            'alih_pengetahuan' => 'Pelatihan pemodelan hidrologi untuk 20 pegawai (contoh).',
            'saran' => 'Lanjutkan pendampingan tahap konstruksi.',
            'rekomendasi' => $rekomendasi,
            'justifikasi_perpanjangan' => $rekomendasi === 'LANJUT' ? 'Tahap konstruksi memerlukan keahlian yang sama (contoh).' : null,
            'tgl_pengesahan' => now()->subDays(3)->format('Y-m-d'),
            'berkas_id' => $b->id, 'created_by' => $this->u['uk_brantas']->id,
        ]);
    }

    private function pdf(string $nama): UploadedFile
    {
        $isi = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj "
            ."3 0 obj<</Type/Page/MediaBox[0 0 595 842]/Parent 2 0 R/Resources<<>>>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF";

        return UploadedFile::fake()->createWithContent($nama, $isi);
    }
}
