<?php

namespace App\Models\Concerns;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\Model;

/**
 * Mencatat CREATE/UPDATE/DELETE ke log_audit (KF-12.01).
 * Kolom terenkripsi dan rahasia disamarkan oleh AuditLogger.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function (Model $m) {
            app(AuditLogger::class)->catat('CREATE', $m->getTable(), $m->getKey(), null, $m->getAttributes(), $m);
        });

        static::updated(function (Model $m) {
            $ubah = $m->getChanges();
            unset($ubah['updated_at']);
            if ($ubah === []) {
                return;
            }
            $lama = array_intersect_key($m->getOriginal(), $ubah);
            app(AuditLogger::class)->catat('UPDATE', $m->getTable(), $m->getKey(), $lama, $ubah, $m);
        });

        static::deleted(function (Model $m) {
            app(AuditLogger::class)->catat('DELETE', $m->getTable(), $m->getKey(), $m->getAttributes(), null, $m);
        });
    }

    /** Kolom yang disamarkan di log audit. */
    public function kolomRahasia(): array
    {
        return property_exists($this, 'auditSamarkan') ? $this->auditSamarkan : [];
    }
}
