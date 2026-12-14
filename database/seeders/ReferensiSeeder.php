<?php

namespace Database\Seeders;

use App\Models\HariLibur;
use App\Models\JenisDokumen;
use App\Models\Negara;
use App\Models\PengaturanPengingat;
use App\Models\SyaratDokumen;
use App\Models\TahapVarian;
use App\Models\VarianLayanan;
use Illuminate\Database\Seeder;

/**
 * Data awal dari draft SE (Perancangan Basis Data: Data awal).
 * Aman dijalankan ulang (upsert).
 */
class ReferensiSeeder extends Seeder
{
    /** Kolom matriks Lampiran C: A.1 A.2 A.3 A.4 B.1 B.2 B.3 B.4 C.1/C.2 C.3 C.4. */
    private const KOLOM = ['A.1', 'A.2', 'A.3', 'A.4', 'B.1', 'B.2', 'B.3', 'B.4', 'C.1|C.2', 'C.3', 'C.4'];

    /**
     * 22 jenis dokumen dan matriksnya. W = wajib, O = opsional, - = tidak berlaku.
     * Sel O berasal dari keputusan 11 Des 2026: D17 pada B.4, D13 sampai D15 pada C.1/C.2.
     */
    private const DOKUMEN = [
        ['D01', 'Dokumen Kerja Sama (Grant Agreement, RoD)', null, 'WWWWWWWWWWW'],
        ['D02', 'Surat Rekomendasi Badan/Negara Donor', null, 'WWWWWWWWWWW'],
        ['D03', 'Form A1 Colombo Plan', null, '-W---W-----'],
        ['D04', 'Form B1 Colombo Plan', null, '-W---W-----'],
        ['D05', 'KAK Individu/Proyek', 'Kerangka Acuan Kerja', 'WWWWWWWW---'],
        ['D06', 'Daftar Riwayat Hidup', null, 'WWWWWWWW---'],
        ['D07', 'Salinan Paspor', 'Halaman identitas paspor yang masih berlaku', 'WWWWWWWWWWW'],
        ['D08', 'Rencana Kerja', null, 'WWWWWWWW---'],
        ['D09', 'Pas Foto 3x4 latar putih', 'Ukuran 3x4, latar putih (BR-10)', 'WWWWWWWWWWW'],
        ['D10', 'Ijazah pendidikan terakhir', null, 'WWWWWWWW---'],
        ['D11', 'Polis asuransi kesehatan', null, 'WWWWWWWW---'],
        ['D12', 'Bukti rekening 3 bulan terakhir', 'Mencakup minimal 3 bulan terakhir dengan saldo minimal USD 2.000 (BR-09)', 'WWWWWWWW---'],
        ['D13', 'Surat Pernyataan dan Jaminan Unit Kerja', 'Soft file yang sudah ditandatangani', '--WW--WWOWW'],
        ['D14', 'Surat Kuasa Unit Kerja', 'Soft file yang sudah ditandatangani', '--WW--WWOWW'],
        ['D15', 'Salinan KTP Penjamin', null, '--WW--WWOWW'],
        ['D16', 'Laporan Evaluasi Unit Kerja', 'Terisi otomatis dari laporan evaluasi tahunan bila sudah diunggah', '----WWWWWWW'],
        ['D17', 'SP Setneg tahun sebelumnya', 'Terisi otomatis dari register izin', '----WWWOWW-'],
        ['D18', 'RPTKA Non-DKPTKA tahun sebelumnya', 'Terisi otomatis dari register izin', '----WWWWWWW'],
        ['D19', 'VITAS, ITAS, MERP tahun sebelumnya (Kemenimipas)', 'Terisi otomatis dari register izin', '------WW-WW'],
        ['D20', 'Visa, Izin Tinggal Dinas, MERP tahun sebelumnya (Kemenlu)', 'Terisi otomatis dari register izin', '----WW--W--'],
        ['D21', 'Tiket pesawat kepulangan', null, '--------WWW'],
        ['D22', 'Boarding pass dan stempel imigrasi', 'Wajib hanya bila TAWNA sudah keluar Indonesia (BR-11)', '--------WWW'],
    ];

    /** Tahap K/L per skema (Lampiran A). [nama, instansi, jenis_izin] */
    private const TAHAP = [
        'AB1' => [['SP Setneg Penugasan', 'KEMENSETNEG', 'SP_SETNEG'], ['Visa, Izin Tinggal Dinas, MERP', 'KEMENLU', 'IZIN_TINGGAL_DINAS'], ['RPTKA Non-DKPTKA', 'KEMNAKER', 'RPTKA']],
        'AB3' => [['SP Setneg Penugasan', 'KEMENSETNEG', 'SP_SETNEG'], ['RPTKA Non-DKPTKA', 'KEMNAKER', 'RPTKA'], ['VITAS, ITAS, MERP', 'KEMENIMIPAS', 'ITAS']],
        'AB4' => [['RPTKA Non-DKPTKA', 'KEMNAKER', 'RPTKA'], ['VITAS, ITAS, MERP', 'KEMENIMIPAS', 'ITAS']],
        'C12' => [['SP Setneg Pengakhiran', 'KEMENSETNEG', 'SP_SETNEG'], ['EPO', 'KEMENLU', 'EPO']],
        'C3' => [['SP Setneg Pengakhiran', 'KEMENSETNEG', 'SP_SETNEG'], ['EPO', 'KEMENIMIPAS', 'EPO']],
        'C4' => [['EPO', 'KEMENIMIPAS', 'EPO']],
    ];

    public function run(): void
    {
        $this->negara();
        $this->varianDanTahap();
        $this->dokumenDanMatriks();
        $this->pengingat();
        $this->hariLibur();
    }

    private function negara(): void
    {
        $data = json_decode(file_get_contents(database_path('data/negara.json')), true);
        Negara::upsert(collect($data)->map(fn ($nama, $kode) => ['kode' => $kode, 'nama' => $nama])->values()->all(), ['kode'], ['nama']);
    }

    private function varianDanTahap(): void
    {
        $jenis = ['A' => ['BARU', 'Baru'], 'B' => ['PERPANJANGAN', 'Perpanjangan'], 'C' => ['EPO', 'EPO']];
        $skema = [1 => 'G2G paspor dinas', 2 => 'G2G Colombo Plan-JICA', 3 => 'G2G paspor umum', 4 => 'B2G paspor umum'];

        foreach ($jenis as $huruf => [$kodeJenis, $labelJenis]) {
            foreach ($skema as $angka => $labelSkema) {
                $kode = "{$huruf}.{$angka}";
                $sla = $huruf === 'C' ? 11 : [1 => 16, 2 => 16, 3 => 30, 4 => 11][$angka];
                VarianLayanan::updateOrCreate(['kode' => $kode], [
                    'jenis_permohonan' => $kodeJenis, 'skema_kode' => $angka,
                    'nama' => "{$labelJenis} · {$labelSkema}", 'sla_hk' => $sla,
                ]);

                $kunciTahap = match (true) {
                    $huruf !== 'C' && in_array($angka, [1, 2]) => 'AB1',
                    $huruf !== 'C' => 'AB'.$angka,
                    in_array($angka, [1, 2]) => 'C12',
                    default => 'C'.$angka,
                };
                foreach (self::TAHAP[$kunciTahap] as $i => [$nama, $instansi, $izin]) {
                    TahapVarian::updateOrCreate(['varian_kode' => $kode, 'urutan' => $i + 1],
                        ['nama_tahap' => $nama, 'instansi' => $instansi, 'jenis_izin' => $izin]);
                }
            }
        }
    }

    private function dokumenDanMatriks(): void
    {
        $peta = ['W' => 'WAJIB', 'O' => 'OPSIONAL', '-' => 'TIDAK_BERLAKU'];
        foreach (self::DOKUMEN as [$kode, $nama, $ket, $matriks]) {
            $jd = JenisDokumen::updateOrCreate(['kode' => $kode], ['nama' => $nama, 'keterangan' => $ket]);
            foreach (self::KOLOM as $i => $kolom) {
                foreach (explode('|', $kolom) as $varian) {
                    SyaratDokumen::query()->updateOrInsert(
                        ['varian_kode' => $varian, 'jenis_dokumen_id' => $jd->id],
                        ['status' => $peta[$matriks[$i]], 'created_at' => now(), 'updated_at' => now()],
                    );
                }
            }
        }
    }

    private function pengingat(): void
    {
        foreach (['MASA_TUGAS' => [90, 60, 30], 'IZIN' => [90, 60, 30], 'LAPORAN' => [30]] as $jenis => $hari) {
            foreach ($hari as $h) {
                PengaturanPengingat::firstOrCreate(['jenis' => $jenis, 'hari_sebelum' => $h], ['aktif' => true]);
            }
        }
    }

    /**
     * Hanya libur nasional bertanggal tetap. Libur bergerak (Idul Fitri, Nyepi, dsb.) dan cuti bersama
     * wajib dilengkapi admin sesuai SKB 3 Menteri tiap tahun.
     */
    private function hariLibur(): void
    {
        foreach ([2026, 2027] as $t) {
            foreach (['01-01' => 'Tahun Baru Masehi', '05-01' => 'Hari Buruh Internasional', '06-01' => 'Hari Lahir Pancasila',
                '08-17' => 'Hari Kemerdekaan RI', '12-25' => 'Hari Raya Natal'] as $md => $ket) {
                HariLibur::updateOrCreate(['tanggal' => "{$t}-{$md}"], ['keterangan' => $ket]);
            }
        }
    }
}
