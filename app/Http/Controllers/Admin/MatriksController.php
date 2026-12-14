<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisDokumen;
use App\Models\SyaratDokumen;
use App\Models\VarianLayanan;
use App\Services\AuditLogger;
use App\Support\Opsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Matriks syarat dokumen per varian (KF-10.03). Perubahan berlaku untuk permohonan yang dibuat setelahnya,
 * karena permohonan berjalan menyimpan salinan sifat dokumen (KF-10.07).
 */
class MatriksController extends Controller
{
    public function index(): Response
    {
        $sel = SyaratDokumen::all()->mapWithKeys(fn ($s) => [$s->varian_kode.'|'.$s->jenis_dokumen_id => $s->status]);

        return Inertia::render('Admin/Matriks', [
            'varian' => VarianLayanan::orderBy('kode')->get()->map(fn ($v) => [
                'kode' => $v->kode, 'jenis' => $v->jenis_permohonan->value, 'skema' => Opsi::skemaLabel($v->skema_kode),
            ]),
            'dokumen' => JenisDokumen::orderBy('kode')->get(['id', 'kode', 'nama', 'keterangan']),
            'sel' => $sel,
        ]);
    }

    public function update(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate([
            'varian_kode' => 'required|exists:varian_layanan,kode',
            'jenis_dokumen_id' => 'required|exists:jenis_dokumen,id',
            'status' => ['required', Rule::in(['WAJIB', 'OPSIONAL', 'TIDAK_BERLAKU'])],
        ]);
        $kunci = ['varian_kode' => $data['varian_kode'], 'jenis_dokumen_id' => $data['jenis_dokumen_id']];
        $lama = SyaratDokumen::where($kunci)->value('status');
        SyaratDokumen::query()->updateOrInsert($kunci, ['status' => $data['status'], 'updated_at' => now(), 'created_at' => now()]);
        $audit->catat('UPDATE', 'syarat_dokumen', $data['jenis_dokumen_id'], ['varian' => $data['varian_kode'], 'status' => $lama], $data);

        return back()->with('sukses', 'Matriks diperbarui. Berlaku untuk permohonan baru.');
    }
}
