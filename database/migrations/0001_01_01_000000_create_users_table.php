<?php

use App\Support\SkemaDb;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Unit organisasi, unit kerja, dan pengguna (Perancangan Basis Data: tabel master).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_organisasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 20)->unique();
            $table->string('nama', 200);
            $table->boolean('aktif')->default(true);
            $table->datetimes();
        });

        Schema::create('unit_kerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_organisasi_id')->constrained('unit_organisasi');
            $table->string('kode', 30)->unique();
            $table->string('nama', 200);
            $table->text('alamat')->nullable();
            $table->boolean('aktif')->default(true);
            $table->datetimes();
        });

        Schema::create('pengguna', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 18)->nullable()->unique();
            $table->string('nama', 150);
            $table->string('email', 150)->unique();
            $table->string('password_hash')->nullable()->comment('Kosong bila memakai SSO');
            $table->string('peran', 20);
            $table->foreignId('unit_organisasi_id')->nullable()->constrained('unit_organisasi');
            $table->foreignId('unit_kerja_id')->nullable()->constrained('unit_kerja');
            $table->boolean('aktif')->default(true);
            $table->dateTime('last_login_at')->nullable();
            $table->rememberToken();
            $table->datetimes();
        });

        SkemaDb::checkIn('pengguna', 'peran', ['OPERATOR_UK', 'VERIFIKATOR_UNOR', 'OPERATOR_BIRO', 'PIMPINAN', 'ADMIN']);
        SkemaDb::check('pengguna', 'chk_pengguna_cakupan',
            "(`peran` <> 'OPERATOR_UK' OR `unit_kerja_id` IS NOT NULL) AND (`peran` <> 'VERIFIKATOR_UNOR' OR `unit_organisasi_id` IS NOT NULL)");

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('pengguna');
        Schema::dropIfExists('unit_kerja');
        Schema::dropIfExists('unit_organisasi');
    }
};
