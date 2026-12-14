<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mitra extends Model
{
    use Auditable;

    protected $table = 'mitra';

    protected $guarded = ['id'];

    public function negara(): BelongsTo
    {
        return $this->belongsTo(Negara::class, 'negara_kode');
    }
}
