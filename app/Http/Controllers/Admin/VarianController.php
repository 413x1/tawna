<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahapPermohonan;
use App\Models\TahapVarian;
use App\Models\VarianLayanan;
use App\Support\Opsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Tahap K/L, urutan, dan SLA per varian (KF-10.04). */
class VarianController extends Controller
{
    public const INSTANSI = ['KEMENSETNEG', 'KEMNAKER', 'KEMENLU', 'KEMENIMIPAS'];

    public const JENIS_IZIN = ['SP_SETNEG', 'RPTKA', 'IZIN_TINGGAL_DINAS', 'ITAS', 'VITAS', 'MERP', 'EPO'];

    public function index(): Response
    {
        return Inertia::render('Admin/Varian', [
            'varian' => VarianLayanan::with('tahap')->orderBy('kode')->get()->map(fn ($v) => [
                'kode' => $v->kode, 'nama' => $v->nama, 'sla_hk' => $v->sla_hk, 'skema' => Opsi::skemaLabel($v->skema_kode),
                'tahap' => $v->tahap->map->only('id', 'urutan', 'nama_tahap', 'instansi', 'jenis_izin'),
            ]),
            'opsi' => ['instansi' => self::INSTANSI, 'jenis_izin' => self::JENIS_IZIN],
        ]);
    }

    public function update(Request $request, string $kode): RedirectResponse
    {
        $data = $request->validate(['nama' => 'required|string|max:150', 'sla_hk' => 'required|integer|min:1|max:200']);
        VarianLayanan::findOrFail($kode)->update($data);

        return back()->with('sukses', "Varian {$kode} disimpan.");
    }

    public function simpanTahap(Request $request, string $kode, ?int $id = null): RedirectResponse
    {
        VarianLayanan::findOrFail($kode);
        $data = $request->validate([
            'urutan' => ['required', 'integer', 'min:1', 'max:9',
                Rule::unique('tahap_varian')->where('varian_kode', $kode)->ignore($id)],
            'nama_tahap' => 'required|string|max:100',
            'instansi' => ['required', Rule::in(self::INSTANSI)],
            'jenis_izin' => ['required', Rule::in(self::JENIS_IZIN)],
        ]);
        $id ? TahapVarian::where('varian_kode', $kode)->findOrFail($id)->update($data)
            : TahapVarian::create($data + ['varian_kode' => $kode]);

        return back()->with('sukses', 'Tahap disimpan. Berlaku untuk permohonan yang dinyatakan lengkap setelah ini.');
    }

    public function hapusTahap(string $kode, int $id): RedirectResponse
    {
        $t = TahapVarian::where('varian_kode', $kode)->findOrFail($id);
        if (TahapPermohonan::where('tahap_varian_id', $t->id)->exists()) {
            return back()->with('galat', 'Tahap sudah dipakai permohonan; ubah saja namanya atau urutannya.');
        }
        $t->delete();

        return back()->with('sukses', 'Tahap dihapus.');
    }
}
