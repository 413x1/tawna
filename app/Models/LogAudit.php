<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Log audit hanya-tambah (KF-12.03). */
class LogAudit extends Model
{
    protected $table = 'log_audit';

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    protected $casts = ['data_lama' => 'array', 'data_baru' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Log audit tidak dapat diubah.'));
        static::deleting(fn () => throw new LogicException('Log audit tidak dapat dihapus.'));
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengguna_id');
    }
}
