<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Matriks syarat (kunci komposit varian_kode + jenis_dokumen_id). Diubah lewat query builder. */
class SyaratDokumen extends Model
{
    protected $table = 'syarat_dokumen';

    public $incrementing = false;

    protected $primaryKey = null;

    protected $guarded = [];

    public function jenisDokumen(): BelongsTo
    {
        return $this->belongsTo(JenisDokumen::class);
    }
}
