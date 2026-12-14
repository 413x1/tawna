<?php

use App\Support\SkemaDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel berkas dan tabel transaksi inti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berkas', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('nama_asli', 255);
            $table->string('mime', 100);
            $table->unsignedBigInteger('ukuran_byte');
            $table->char('sha256', 64);
            $table->string('path_objek', 300);
            $table->foreignId('berkas_sebelumnya_id')->nullable()->constrained('berkas');
            $table->string('status_pindai', 10)->default('BELUM');
            $table->foreignId('diunggah_oleh')->constrained('pengguna');
            $table->dateTime('created_at');
        });
        SkemaDb::checkIn('berkas', 'status_pindai', ['BELUM', 'BERSIH', 'TERINFEKSI']);

        Schema::create('tawna', function (Blueprint $table) {
            $table->id();
            $table->string('nama_lengkap', 200);
            $table->char('jenis_kelamin', 1)->nullable();
            $table->string('tempat_lahir', 100)->nullable();
            $table->date('tgl_lahir');
            $table->char('kewarganegaraan', 2);
            $table->foreign('kewarganegaraan')->references('kode')->on('negara');
            $table->text('no_paspor')->comment('(E) terenkripsi di level aplikasi');
            $table->char('no_paspor_hash', 64);
            $table->string('jenis_paspor', 6);
            $table->date('paspor_berlaku_sampai');
            $table->string('pendidikan_terakhir', 100)->nullable();
            $table->string('keahlian', 200)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('telepon', 30)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('pengguna');
            $table->foreignId('updated_by')->nullable()->constrained('pengguna');
            $table->datetimes();
            $table->softDeletesDatetime();
            $table->unique(['no_paspor_hash', 'kewarganegaraan']);
        });
        SkemaDb::checkIn('tawna', 'jenis_kelamin', ['L', 'P'], true);
        SkemaDb::checkIn('tawna', 'jenis_paspor', ['DINAS', 'UMUM']);
        if (SkemaDb::mysql()) {
            DB::statement('ALTER TABLE `tawna` ADD FULLTEXT INDEX `ft_tawna_nama` (`nama_lengkap`) WITH PARSER ngram');
        }

        Schema::create('penugasan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tawna_id')->constrained('tawna');
            $table->foreignId('kerja_sama_id')->constrained('kerja_sama');
            $table->foreignId('unit_kerja_id')->constrained('unit_kerja');
            $table->foreignId('ditugaskan_oleh')->nullable()->constrained('pengguna');
            $table->string('jabatan', 150);
            $table->string('lokasi', 200)->nullable();
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->string('status', 10)->default('DRAF');
            $table->foreignId('penugasan_sebelumnya_id')->nullable()->constrained('penugasan');
            $table->foreignId('created_by')->nullable()->constrained('pengguna');
            $table->foreignId('updated_by')->nullable()->constrained('pengguna');
            $table->datetimes();
            $table->softDeletesDatetime();
            $table->index(['unit_kerja_id', 'status']);
            $table->index(['status', 'tgl_selesai']);
        });
        SkemaDb::checkIn('penugasan', 'status', ['DRAF', 'AKTIF', 'SELESAI', 'BERAKHIR']);
        SkemaDb::check('penugasan', 'chk_penugasan_tanggal', '`tgl_selesai` > `tgl_mulai`');

        Schema::create('permohonan', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 20)->nullable()->unique();
            $table->foreignId('penugasan_id')->constrained('penugasan');
            $table->string('varian_kode', 4);
            $table->foreign('varian_kode')->references('kode')->on('varian_layanan')->cascadeOnUpdate();
            $table->string('status', 25)->default('DRAF');
            $table->string('jalur_pengajuan', 10);
            $table->dateTime('tgl_dikirim')->nullable();
            $table->dateTime('tgl_disetujui_unor')->nullable();
            $table->date('tgl_lengkap')->nullable();
            $table->date('sla_batas')->nullable();
            $table->dateTime('tgl_selesai')->nullable();
            $table->text('alasan_tolak')->nullable();
            $table->boolean('sudah_keluar_indonesia')->default(false)->comment('BR-11: boarding pass wajib bila true');
            $table->foreignId('created_by')->constrained('pengguna');
            $table->foreignId('updated_by')->nullable()->constrained('pengguna');
            $table->tinyInteger('slot_aktif')->nullable()
                ->storedAs("CASE WHEN status IN ('SELESAI','DITOLAK','DIBATALKAN') THEN NULL ELSE 1 END");
            $table->datetimes();
            $table->unique(['penugasan_id', 'slot_aktif'], 'uq_permohonan_slot_aktif');
            $table->index(['status', 'sla_batas']);
        });
        SkemaDb::checkIn('permohonan', 'status', ['DRAF', 'MENUNGGU_UNOR', 'DIKEMBALIKAN_UNOR', 'MENUNGGU_VERIFIKASI',
            'DIKEMBALIKAN_BIRO', 'DIPROSES_KL', 'SELESAI', 'DITOLAK', 'DIBATALKAN']);
        SkemaDb::checkIn('permohonan', 'jalur_pengajuan', ['UNIT_KERJA', 'UNOR']);

        Schema::create('dokumen_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen');
            $table->string('status_syarat', 10);
            $table->foreignId('berkas_id')->nullable()->constrained('berkas');
            $table->string('status_verifikasi', 15)->default('BELUM');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('pengguna');
            $table->dateTime('diverifikasi_at')->nullable();
            $table->datetimes();
            $table->unique(['permohonan_id', 'jenis_dokumen_id']);
        });
        SkemaDb::checkIn('dokumen_permohonan', 'status_syarat', ['WAJIB', 'OPSIONAL']);
        SkemaDb::checkIn('dokumen_permohonan', 'status_verifikasi', ['BELUM', 'SESUAI', 'PERLU_PERBAIKAN']);

        Schema::create('tahap_permohonan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->foreignId('tahap_varian_id')->constrained('tahap_varian');
            $table->smallInteger('urutan');
            $table->string('status', 15)->default('BELUM_DIMULAI');
            $table->date('tgl_ajuan')->nullable();
            $table->string('no_registrasi', 100)->nullable();
            $table->date('tgl_terbit')->nullable();
            $table->string('no_dokumen', 100)->nullable();
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas');
            $table->text('catatan')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('pengguna');
            $table->datetimes();
            $table->unique(['permohonan_id', 'urutan']);
        });
        SkemaDb::checkIn('tahap_permohonan', 'status', ['BELUM_DIMULAI', 'DIAJUKAN', 'TERBIT', 'DITOLAK']);

        Schema::create('izin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan');
            $table->foreignId('tahap_permohonan_id')->nullable()->unique()->constrained('tahap_permohonan');
            $table->string('jenis_izin', 30);
            $table->string('nomor', 100);
            $table->date('tgl_terbit');
            $table->date('berlaku_mulai')->nullable();
            $table->date('berlaku_sampai')->nullable()->index();
            $table->foreignId('berkas_id')->nullable()->constrained('berkas');
            $table->foreignId('created_by')->nullable()->constrained('pengguna');
            $table->datetimes();
        });
        SkemaDb::checkIn('izin', 'jenis_izin', ['SP_SETNEG', 'RPTKA', 'IZIN_TINGGAL_DINAS', 'ITAS', 'VITAS', 'MERP', 'EPO']);

        Schema::create('riwayat_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained('permohonan')->cascadeOnDelete();
            $table->string('kode_transisi', 4);
            $table->string('status_dari', 25);
            $table->string('status_ke', 25);
            $table->foreignId('oleh')->constrained('pengguna');
            $table->text('catatan')->nullable();
            $table->dateTime('created_at');
        });

        Schema::create('laporan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_id')->constrained('penugasan');
            $table->string('jenis', 15);
            $table->date('periode_mulai');
            $table->date('periode_selesai');
            $table->text('ringkasan_tugas')->nullable();
            $table->text('capaian')->nullable();
            $table->text('perkembangan_proyek')->nullable();
            $table->text('alih_pengetahuan')->nullable();
            $table->text('saran')->nullable();
            $table->string('rekomendasi', 10)->nullable();
            $table->text('justifikasi_perpanjangan')->nullable();
            $table->date('tgl_pengesahan')->nullable();
            $table->foreignId('berkas_id')->constrained('berkas');
            $table->dateTime('diterima_unor_at')->nullable();
            $table->foreignId('diterima_oleh')->nullable()->constrained('pengguna');
            $table->foreignId('created_by')->nullable()->constrained('pengguna');
            $table->foreignId('updated_by')->nullable()->constrained('pengguna');
            $table->datetimes();
            $table->softDeletesDatetime();
        });
        SkemaDb::checkIn('laporan', 'jenis', ['PERKEMBANGAN', 'EVALUASI']);
        SkemaDb::checkIn('laporan', 'rekomendasi', ['LANJUT', 'AKHIRI'], true);
        SkemaDb::check('laporan', 'chk_laporan_justifikasi',
            "NOT (`jenis` = 'EVALUASI' AND `rekomendasi` = 'LANJUT' AND `justifikasi_perpanjangan` IS NULL)");
    }

    public function down(): void
    {
        foreach (['laporan', 'riwayat_status', 'izin', 'tahap_permohonan', 'dokumen_permohonan', 'permohonan',
            'penugasan', 'tawna', 'berkas'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
