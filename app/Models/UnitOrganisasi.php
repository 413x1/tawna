<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UnitOrganisasi extends Model
{
    use Auditable;

    protected $table = 'unit_organisasi';

    protected $guarded = ['id'];

    protected $casts = ['aktif' => 'boolean'];

    public function unitKerja(): HasMany
    {
        return $this->hasMany(UnitKerja::class);
    }
}
