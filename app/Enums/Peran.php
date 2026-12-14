<?php

namespace App\Enums;

enum Peran: string
{
    case OPERATOR_UK = 'OPERATOR_UK';
    case VERIFIKATOR_UNOR = 'VERIFIKATOR_UNOR';
    case OPERATOR_BIRO = 'OPERATOR_BIRO';
    case PIMPINAN = 'PIMPINAN';
    case ADMIN = 'ADMIN';

    public function label(): string
    {
        return match ($this) {
            self::OPERATOR_UK => 'Operator Unit Kerja',
            self::VERIFIKATOR_UNOR => 'Verifikator Unor',
            self::OPERATOR_BIRO => 'Operator Biro PAKLN',
            self::PIMPINAN => 'Pimpinan',
            self::ADMIN => 'Administrator',
        };
    }

    public static function opsi(): array
    {
        return array_map(fn (self $p) => ['value' => $p->value, 'label' => $p->label()], self::cases());
    }
}
