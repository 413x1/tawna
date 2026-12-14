<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class TahapVarian extends Model
{
    use Auditable;

    protected $table = 'tahap_varian';

    protected $guarded = ['id'];

    protected $casts = ['urutan' => 'integer'];
}
