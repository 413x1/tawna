<?php

namespace App\Models;

use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\DalamCakupan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penugasan extends Model
{
    use Auditable, DalamCakupan, SoftDeletes;

    protected $table = 'penugasan';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'status' => StatusPenugasan::class,
            'tgl_mulai' => 'date:Y-m-d',
            'tgl_selesai' => 'date:Y-m-d',
        ];
    }

    protected function cakupanRelasi(): ?string
    {
        return null;
    }

    public function tawna(): BelongsTo
    {
        return $this->belongsTo(Tawna::class);
    }

    public function kerjaSama(): BelongsTo
    {
        return $this->belongsTo(KerjaSama::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function sebelumnya(): BelongsTo
    {
        return $this->belongsTo(Penugasan::class, 'penugasan_sebelumnya_id');
    }

    public function izin(): HasMany
    {
        return $this->hasMany(Izin::class)->orderBy('tgl_terbit');
    }

    public function permohonan(): HasMany
    {
        return $this->hasMany(Permohonan::class)->latest('id');
    }

    public function permohonanBerjalan(): HasOne
    {
        return $this->hasOne(Permohonan::class)->whereIn('status', StatusPermohonan::berjalan());
    }

    public function laporan(): HasMany
    {
        return $this->hasMany(Laporan::class)->orderByDesc('periode_mulai');
    }

    /** Kode tampilan, misal PEN-2026-031. */
    public function kode(): string
    {
        return sprintf('PEN-%s-%03d', $this->tgl_mulai?->format('Y') ?? '0000', $this->id);
    }
}
