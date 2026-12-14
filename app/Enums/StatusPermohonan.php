<?php

namespace App\Enums;

enum StatusPermohonan: string
{
    case DRAF = 'DRAF';
    case MENUNGGU_UNOR = 'MENUNGGU_UNOR';
    case DIKEMBALIKAN_UNOR = 'DIKEMBALIKAN_UNOR';
    case MENUNGGU_VERIFIKASI = 'MENUNGGU_VERIFIKASI';
    case DIKEMBALIKAN_BIRO = 'DIKEMBALIKAN_BIRO';
    case DIPROSES_KL = 'DIPROSES_KL';
    case SELESAI = 'SELESAI';
    case DITOLAK = 'DITOLAK';
    case DIBATALKAN = 'DIBATALKAN';

    public function label(): string
    {
        return match ($this) {
            self::DRAF => 'Draf',
            self::MENUNGGU_UNOR => 'Menunggu Unor',
            self::DIKEMBALIKAN_UNOR => 'Dikembalikan Unor',
            self::MENUNGGU_VERIFIKASI => 'Menunggu verifikasi',
            self::DIKEMBALIKAN_BIRO => 'Dikembalikan Biro',
            self::DIPROSES_KL => 'Diproses K/L',
            self::SELESAI => 'Selesai',
            self::DITOLAK => 'Ditolak',
            self::DIBATALKAN => 'Dibatalkan',
        };
    }

    public function final(): bool
    {
        return in_array($this, [self::SELESAI, self::DITOLAK, self::DIBATALKAN], true);
    }

    /** Status yang masih bisa diubah dokumennya oleh pengaju. */
    public function dapatDiubahPengaju(): bool
    {
        return in_array($this, [self::DRAF, self::DIKEMBALIKAN_UNOR, self::DIKEMBALIKAN_BIRO], true);
    }

    /** @return list<string> */
    public static function berjalan(): array
    {
        return array_values(array_map(fn (self $s) => $s->value,
            array_filter(self::cases(), fn (self $s) => ! $s->final())));
    }

    public static function opsi(): array
    {
        return array_map(fn (self $s) => ['value' => $s->value, 'label' => $s->label()], self::cases());
    }
}
