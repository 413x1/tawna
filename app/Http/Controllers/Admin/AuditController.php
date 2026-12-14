<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Pencarian log audit (KF-12.02). Hanya baca (KF-12.03). */
class AuditController extends Controller
{
    public function index(Request $request): Response
    {
        $f = $request->only('pengguna', 'entitas', 'aksi', 'dari', 'sampai', 'entitas_id');

        $data = LogAudit::with('pengguna:id,nama')
            ->when($f['pengguna'] ?? null, fn ($q, $v) => $q->where('pengguna_id', $v))
            ->when($f['entitas'] ?? null, fn ($q, $v) => $q->where('entitas', $v))
            ->when($f['entitas_id'] ?? null, fn ($q, $v) => $q->where('entitas_id', $v))
            ->when($f['aksi'] ?? null, fn ($q, $v) => $q->where('aksi', $v))
            ->when($f['dari'] ?? null, fn ($q, $v) => $q->where('created_at', '>=', $v.' 00:00:00'))
            ->when($f['sampai'] ?? null, fn ($q, $v) => $q->where('created_at', '<=', $v.' 23:59:59'))
            ->latest('id')->paginate(50)->withQueryString()
            ->through(fn ($l) => [
                'id' => $l->id, 'waktu' => $l->created_at->toIso8601String(), 'pengguna' => $l->pengguna?->nama ?? 'Sistem',
                'aksi' => $l->aksi, 'entitas' => $l->entitas, 'entitas_id' => $l->entitas_id,
                'data_lama' => $l->data_lama, 'data_baru' => $l->data_baru, 'ip' => $l->ip,
            ]);

        return Inertia::render('Admin/Audit', [
            'data' => $data,
            'filter' => $f,
            'opsi' => [
                'pengguna' => User::orderBy('nama')->get(['id', 'nama'])->map(fn ($u) => ['value' => $u->id, 'label' => $u->nama]),
                'entitas' => LogAudit::query()->distinct()->orderBy('entitas')->pluck('entitas'),
                'aksi' => ['LOGIN', 'CREATE', 'UPDATE', 'DELETE', 'TRANSISI', 'UNDUH_BERKAS', 'EKSPOR'],
            ],
        ]);
    }
}
