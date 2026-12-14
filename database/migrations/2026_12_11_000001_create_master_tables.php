<?php

use App\Support\SkemaDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel master dan referensi: negara, mitra, kerja sama, jenis dokumen, varian,
 * tahap varian, syarat dokumen, hari libur, pengaturan pengingat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('negara', function (Blueprint $table) {
            $table->char('kode', 2)->primary()->comment('ISO 3166-1 alpha-2');
            $table->string('nama', 100);
        });

        Schema::create('mitra', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 200);
            $table->string('jenis', 20);
            $table->char('negara_kode', 2)->nullable();
            $table->foreign('negara_kode')->references('kode')->on('negara');
            $table->datetimes();
        });
        SkemaDb::checkIn('mitra', 'jenis', ['NEGARA', 'LEMBAGA', 'BADAN_USAHA']);

        Schema::create('kerja_sama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitra_id')->constrained('mitra');
            $table->foreignId('unit_organisasi_id')->constrained('unit_organisasi');
            $table->string('judul', 300);
            $table->string('nomor_dokumen', 100)->nullable();
            $table->string('skema', 5);
            $table->boolean('colombo_plan_jica')->default(false);
            $table->date('tgl_mulai')->nullable();
            $table->date('tgl_selesai')->nullable();
            $table->datetimes();
        });
        SkemaDb::checkIn('kerja_sama', 'skema', ['G2G', 'B2G']);

        Schema::create('jenis_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 200);
            $table->text('keterangan')->nullable();
            $table->string('format_diizinkan', 50)->default('pdf,jpg,png');
            $table->datetimes();
        });

        Schema::create('varian_layanan', function (Blueprint $table) {
            $table->string('kode', 4)->primary();
            $table->string('jenis_permohonan', 15);
            $table->smallInteger('skema_kode');
            $table->string('nama', 150);
            $table->smallInteger('sla_hk');
            $table->datetimes();
        });
        SkemaDb::checkIn('varian_layanan', 'jenis_permohonan', ['BARU', 'PERPANJANGAN', 'EPO']);
        SkemaDb::check('varian_layanan', 'chk_varian_layanan_skema', '`skema_kode` BETWEEN 1 AND 4');

        Schema::create('tahap_varian', function (Blueprint $table) {
            $table->id();
            $table->string('varian_kode', 4);
            $table->foreign('varian_kode')->references('kode')->on('varian_layanan')->cascadeOnUpdate();
            $table->smallInteger('urutan');
            $table->string('nama_tahap', 100);
            $table->string('instansi', 20);
            $table->string('jenis_izin', 30);
            $table->datetimes();
            $table->unique(['varian_kode', 'urutan']);
        });
        SkemaDb::checkIn('tahap_varian', 'instansi', ['KEMENSETNEG', 'KEMNAKER', 'KEMENLU', 'KEMENIMIPAS']);

        Schema::create('syarat_dokumen', function (Blueprint $table) {
            $table->string('varian_kode', 4);
            $table->foreignId('jenis_dokumen_id')->constrained('jenis_dokumen');
            $table->string('status', 15);
            $table->datetimes();
            $table->primary(['varian_kode', 'jenis_dokumen_id']);
            $table->foreign('varian_kode')->references('kode')->on('varian_layanan')->cascadeOnUpdate();
        });
        SkemaDb::checkIn('syarat_dokumen', 'status', ['WAJIB', 'OPSIONAL', 'TIDAK_BERLAKU']);

        Schema::create('hari_libur', function (Blueprint $table) {
            $table->date('tanggal')->primary();
            $table->string('keterangan', 150);
        });

        Schema::create('pengaturan_pengingat', function (Blueprint $table) {
            $table->id();
            $table->string('jenis', 20);
            $table->smallInteger('hari_sebelum');
            $table->boolean('aktif')->default(true);
            $table->datetimes();
            $table->unique(['jenis', 'hari_sebelum']);
        });
        SkemaDb::checkIn('pengaturan_pengingat', 'jenis', ['MASA_TUGAS', 'IZIN', 'LAPORAN']);
    }

    public function down(): void
    {
        foreach (['pengaturan_pengingat', 'hari_libur', 'syarat_dokumen', 'tahap_varian', 'varian_layanan',
            'jenis_dokumen', 'kerja_sama', 'mitra', 'negara'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
