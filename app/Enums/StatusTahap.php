<?php

namespace App\Enums;

enum StatusTahap: string
{
    case BELUM_DIMULAI = 'BELUM_DIMULAI';
    case DIAJUKAN = 'DIAJUKAN';
    case TERBIT = 'TERBIT';
    case DITOLAK = 'DITOLAK';
}
