<?php

namespace App\Enums;

enum StatusPenugasan: string
{
    case DRAF = 'DRAF';
    case AKTIF = 'AKTIF';
    case SELESAI = 'SELESAI';
    case BERAKHIR = 'BERAKHIR';
}
