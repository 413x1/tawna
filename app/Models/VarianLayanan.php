<?php

namespace App\Models;

use App\Enums\JenisPermohonan;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VarianLayanan extends Model
{
    use Auditable;

    protected $table = 'varian_layanan';

    protected $primaryKey = 'kode';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['jenis_permohonan' => JenisPermohonan::class, 'sla_hk' => 'integer', 'skema_kode' => 'integer'];

    public function tahap(): HasMany
    {
        return $this->hasMany(TahapVarian::class, 'varian_kode')->orderBy('urutan');
    }

    public function syarat(): HasMany
    {
        return $this->hasMany(SyaratDokumen::class, 'varian_kode');
    }
}
