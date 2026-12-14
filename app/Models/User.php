<?php

namespace App\Models;

use App\Enums\Peran;
use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Pengguna aplikasi (tabel pengguna).
 */
class User extends Authenticatable
{
    use Auditable;

    protected $table = 'pengguna';

    protected $authPasswordName = 'password_hash';

    protected $guarded = ['id'];

    protected $hidden = ['password_hash', 'remember_token'];

    protected array $auditSamarkan = ['password_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'peran' => Peran::class,
            'aktif' => 'boolean',
            'last_login_at' => 'datetime',
            'password_hash' => 'hashed',
        ];
    }

    public function unitOrganisasi(): BelongsTo
    {
        return $this->belongsTo(UnitOrganisasi::class);
    }

    public function unitKerja(): BelongsTo
    {
        return $this->belongsTo(UnitKerja::class);
    }

    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'pengguna_id');
    }

    public function adalah(Peran ...$peran): bool
    {
        return in_array($this->peran, $peran, true);
    }

    public function pengaju(): bool
    {
        return $this->adalah(Peran::OPERATOR_UK, Peran::VERIFIKATOR_UNOR);
    }

    /** Uraian unit untuk tampilan, misal "Operator Unit Kerja · BBWS Brantas". */
    public function uraianPeran(): string
    {
        $unit = match ($this->peran) {
            Peran::OPERATOR_UK => $this->unitKerja?->nama,
            Peran::VERIFIKATOR_UNOR => $this->unitOrganisasi?->nama,
            Peran::OPERATOR_BIRO, Peran::ADMIN => 'Biro PAKLN',
            default => $this->unitOrganisasi?->nama,
        };

        return $this->peran->label().($unit ? ' · '.$unit : '');
    }
}
