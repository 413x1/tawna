<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Bantuan migrasi untuk constraint yang khusus MySQL 8.4.
 * Pada SQLite (uji otomatis) constraint ini dilewati; validasi tetap ada di lapisan layanan.
 */
class SkemaDb
{
    public static function mysql(): bool
    {
        return DB::connection()->getDriverName() === 'mysql';
    }

    /** CHECK constraint (ditegakkan MySQL sejak 8.0.16). */
    public static function check(string $tabel, string $nama, string $ekspresi): void
    {
        if (static::mysql()) {
            DB::statement("ALTER TABLE `{$tabel}` ADD CONSTRAINT `{$nama}` CHECK ({$ekspresi})");
        }
    }

    /** CHECK nilai kolom harus salah satu dari daftar. */
    public static function checkIn(string $tabel, string $kolom, array $nilai, bool $nullable = false): void
    {
        $daftar = implode(',', array_map(fn ($v) => "'".$v."'", $nilai));
        $ekspresi = "`{$kolom}` IN ({$daftar})".($nullable ? " OR `{$kolom}` IS NULL" : '');
        static::check($tabel, "chk_{$tabel}_{$kolom}", $ekspresi);
    }
}
