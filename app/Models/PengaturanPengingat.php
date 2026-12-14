<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class PengaturanPengingat extends Model
{
    use Auditable;

    protected $table = 'pengaturan_pengingat';

    protected $guarded = ['id'];

    protected $casts = ['aktif' => 'boolean', 'hari_sebelum' => 'integer'];
}
