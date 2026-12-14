<?php

namespace App\Enums;

enum JenisPermohonan: string
{
    case BARU = 'BARU';
    case PERPANJANGAN = 'PERPANJANGAN';
    case EPO = 'EPO';

    public function huruf(): string
    {
        return match ($this) {
            self::BARU => 'A',
            self::PERPANJANGAN => 'B',
            self::EPO => 'C',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::BARU => 'Baru',
            self::PERPANJANGAN => 'Perpanjangan',
            self::EPO => 'EPO',
        };
    }
}
