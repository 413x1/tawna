<?php

namespace App\Services;

use App\Models\LogAudit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

/**
 * Penulis log audit hanya-tambah (KF-12.01). Kolom rahasia disamarkan.
 */
class AuditLogger
{
    private const SAMARAN = '***';

    public function catat(string $aksi, string $entitas, mixed $entitasId = null, ?array $lama = null,
        ?array $baru = null, ?Model $model = null): void
    {
        $rahasia = $model && method_exists($model, 'kolomRahasia') ? $model->kolomRahasia() : [];

        LogAudit::create([
            'pengguna_id' => Auth::id(),
            'aksi' => $aksi,
            'entitas' => $entitas,
            'entitas_id' => is_numeric($entitasId) ? (int) $entitasId : null,
            'data_lama' => $this->samarkan($lama, $rahasia),
            'data_baru' => $this->samarkan($baru, $rahasia),
            'ip' => app()->runningInConsole() ? null : Request::ip(),
            'user_agent' => app()->runningInConsole() ? 'console' : substr((string) Request::userAgent(), 0, 300),
        ]);
    }

    private function samarkan(?array $data, array $rahasia): ?array
    {
        if ($data === null) {
            return null;
        }
        foreach ($rahasia as $k) {
            if (array_key_exists($k, $data)) {
                $data[$k] = self::SAMARAN;
            }
        }

        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value
            : ($v instanceof \DateTimeInterface ? $v->format('Y-m-d H:i:s') : $v), $data);
    }
}
