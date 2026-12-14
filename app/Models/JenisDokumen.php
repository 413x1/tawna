<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class JenisDokumen extends Model
{
    use Auditable;

    protected $table = 'jenis_dokumen';

    protected $guarded = ['id'];
}
