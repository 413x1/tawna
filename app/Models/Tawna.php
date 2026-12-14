<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tawna extends Model
{
    use Auditable, SoftDeletes;

    protected $table = 'tawna';

    protected $guarded = ['id'];

    protected $hidden = ['no_paspor_hash'];

    protected array $auditSamarkan = ['no_paspor', 'no_paspor_hash'];

    protected function casts(): array
    {
        return [
            'no_paspor' => 'encrypted',
            'tgl_lahir' => 'date:Y-m-d',
            'paspor_berlaku_sampai' => 'date:Y-m-d',
        ];
    }

    public static function hashPaspor(string $nomor): string
    {
        return hash('sha256', strtoupper(preg_replace('/\s+/', '', $nomor)));
    }

    public function negara(): BelongsTo
    {
        return $this->belongsTo(Negara::class, 'kewarganegaraan', 'kode');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(Penugasan::class)->orderByDesc('tgl_mulai');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * TAWNA terlihat bila punya penugasan di cakupan pengguna, atau dibuat oleh pengguna di unit yang sama
     * (TAWNA baru yang belum punya penugasan).
     */
    public function scopeDalamCakupan(Builder $q, User $u): Builder
    {
        return match ($u->peran) {
            Peran::OPERATOR_UK => $q->where(fn ($w) => $w
                ->whereHas('penugasan', fn ($p) => $p->where('unit_kerja_id', $u->unit_kerja_id))
                ->orWhereHas('pembuat', fn ($p) => $p->where('unit_kerja_id', $u->unit_kerja_id))),
            Peran::VERIFIKATOR_UNOR => $q->where(fn ($w) => $w
                ->whereHas('penugasan.unitKerja', fn ($k) => $k->where('unit_organisasi_id', $u->unit_organisasi_id))
                ->orWhereHas('pembuat', fn ($p) => $p->where('unit_organisasi_id', $u->unit_organisasi_id))),
            default => $q,
        };
    }

    /** No paspor disamarkan untuk daftar (misal TK12****67). */
    public function pasporSamar(): string
    {
        $n = (string) $this->no_paspor;

        return strlen($n) <= 4 ? $n : substr($n, 0, 2).str_repeat('*', max(strlen($n) - 4, 1)).substr($n, -2);
    }
}
