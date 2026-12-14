<?php

namespace App\Models;

use App\Enums\StatusTahap;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TahapPermohonan extends Model
{
    use Auditable;

    protected $table = 'tahap_permohonan';

    protected $guarded = ['id'];

    protected $casts = [
        'status' => StatusTahap::class,
        'urutan' => 'integer',
        'tgl_ajuan' => 'date:Y-m-d',
        'tgl_terbit' => 'date:Y-m-d',
        'berlaku_mulai' => 'date:Y-m-d',
        'berlaku_sampai' => 'date:Y-m-d',
    ];

    public function permohonan(): BelongsTo
    {
        return $this->belongsTo(Permohonan::class);
    }

    public function tahapVarian(): BelongsTo
    {
        return $this->belongsTo(TahapVarian::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }
}
