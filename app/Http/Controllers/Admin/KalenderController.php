<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HariLibur;
use App\Models\PengaturanPengingat;
use App\Services\AuditLogger;
use App\Services\KalenderKerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Hari libur dan cuti bersama (KF-10.05), jarak hari pengingat (KF-10.06). */
class KalenderController extends Controller
{
    public function index(Request $request): Response
    {
        $tahun = $request->integer('tahun') ?: (int) now(config('tawna.zona'))->year;

        return Inertia::render('Admin/Kalender', [
            'tahun' => $tahun,
            'libur' => HariLibur::whereYear('tanggal', $tahun)->orderBy('tanggal')->get()
                ->map(fn ($h) => ['tanggal' => substr((string) $h->tanggal, 0, 10), 'keterangan' => $h->keterangan]),
            'pengingat' => PengaturanPengingat::orderBy('jenis')->orderByDesc('hari_sebelum')->get(['id', 'jenis', 'hari_sebelum', 'aktif']),
        ]);
    }

    public function simpanLibur(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $request->validate(['tanggal' => 'required|date', 'keterangan' => 'required|string|max:150']);
        HariLibur::updateOrCreate(['tanggal' => $data['tanggal']], ['keterangan' => $data['keterangan']]);
        KalenderKerja::lupakanCache();
        $audit->catat('UPDATE', 'hari_libur', null, null, $data);

        return back()->with('sukses', 'Hari libur disimpan.');
    }

    public function hapusLibur(string $tanggal, AuditLogger $audit): RedirectResponse
    {
        HariLibur::whereDate('tanggal', $tanggal)->delete();
        KalenderKerja::lupakanCache();
        $audit->catat('DELETE', 'hari_libur', null, ['tanggal' => $tanggal]);

        return back()->with('sukses', 'Hari libur dihapus.');
    }

    public function simpanPengingat(Request $request, ?int $id = null): RedirectResponse
    {
        $data = $request->validate([
            'jenis' => ['required', Rule::in(['MASA_TUGAS', 'IZIN', 'LAPORAN'])],
            'hari_sebelum' => ['required', 'integer', 'min:1', 'max:365',
                Rule::unique('pengaturan_pengingat')->where('jenis', $request->input('jenis'))->ignore($id)],
            'aktif' => 'boolean',
        ]);
        $id ? PengaturanPengingat::findOrFail($id)->update($data) : PengaturanPengingat::create($data);

        return back()->with('sukses', 'Pengaturan pengingat disimpan.');
    }

    public function hapusPengingat(int $id): RedirectResponse
    {
        PengaturanPengingat::findOrFail($id)->delete();

        return back()->with('sukses', 'Pengaturan pengingat dihapus.');
    }
}
