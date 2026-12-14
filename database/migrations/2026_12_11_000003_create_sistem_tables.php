<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel sistem: notifikasi, pengingat terkirim, log audit.
 * Catatan produksi: pengguna basis data aplikasi hanya diberi INSERT dan SELECT pada log_audit
 * (lihat docs/deploy/mysql-grant.sql).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->constrained('pengguna');
            $table->string('judul', 200);
            $table->text('isi');
            $table->string('tautan', 300)->nullable();
            $table->dateTime('dibaca_at')->nullable();
            $table->dateTime('surel_terkirim_at')->nullable();
            $table->dateTime('created_at');
            $table->index(['pengguna_id', 'dibaca_at']);
        });

        Schema::create('pengingat_terkirim', function (Blueprint $table) {
            $table->id();
            $table->string('entitas', 20);
            $table->unsignedBigInteger('entitas_id');
            $table->smallInteger('hari_sebelum');
            $table->dateTime('created_at');
            $table->unique(['entitas', 'entitas_id', 'hari_sebelum']);
        });

        Schema::create('log_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengguna_id')->nullable()->constrained('pengguna');
            $table->string('aksi', 30);
            $table->string('entitas', 50);
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->json('data_lama')->nullable();
            $table->json('data_baru')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->dateTime('created_at');
            $table->index(['entitas', 'entitas_id']);
            $table->index(['pengguna_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_audit');
        Schema::dropIfExists('pengingat_terkirim');
        Schema::dropIfExists('notifikasi');
    }
};
