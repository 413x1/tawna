<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Laporan extends Model
{
    use Auditable, DalamCakupan, SoftDeletes;

    protected $table = 'laporan';

    protected $guarded = ['id'];

    protected $casts = [
        'periode_mulai' => 'date:Y-m-d',
        'periode_selesai' => 'date:Y-m-d',
        'tgl_pengesahan' => 'date:Y-m-d',
        'diterima_unor_at' => 'datetime',
    ];

    protected function cakupanRelasi(): ?string
    {
        return 'penugasan';
    }

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class);
    }

    public function berkas(): BelongsTo
    {
        return $this->belongsTo(Berkas::class);
    }

    public function penerima(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diterima_oleh');
    }
}
