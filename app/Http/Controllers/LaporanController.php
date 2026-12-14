<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Models\Laporan;
use App\Models\Penugasan;
use App\Services\BerkasService;
use App\Services\LaporanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Laporan perkembangan TAWNA dan evaluasi Unit Kerja (F-09). */
class LaporanController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        $penugasanId = $request->integer('penugasan') ?: null;

        $laporan = Laporan::dalamCakupan($u)->with('penugasan.tawna', 'penugasan.unitKerja', 'penerima')
            ->when($penugasanId, fn ($q) => $q->where('penugasan_id', $penugasanId))
            ->latest('id')->paginate(20)->withQueryString()
            ->through(fn (Laporan $l) => [
                'id' => $l->id,
                'jenis' => $l->jenis,
                'tawna' => $l->penugasan->tawna->nama_lengkap,
                'tawna_id' => $l->penugasan->tawna_id,
                'unit_kerja' => $l->penugasan->unitKerja->nama,
                'periode_mulai' => $l->periode_mulai->format('Y-m-d'),
                'periode_selesai' => $l->periode_selesai->format('Y-m-d'),
                'rekomendasi' => $l->rekomendasi,
                'tgl_pengesahan' => $l->tgl_pengesahan?->format('Y-m-d'),
                'berkas_id' => $l->berkas_id,
                'diterima' => $l->diterima_unor_at?->toIso8601String(),
                'penerima' => $l->penerima?->nama,
                'ringkasan' => $l->only('ringkasan_tugas', 'capaian', 'perkembangan_proyek', 'alih_pengetahuan', 'saran', 'justifikasi_perpanjangan'),
            ]);

        // Status kepatuhan laporan per TAWNA aktif (KF-09.04).
        $kepatuhan = Penugasan::dalamCakupan($u)->where('status', StatusPenugasan::AKTIF)
            ->with('tawna', 'unitKerja')
            ->withExists([
                'laporan as ada_perkembangan' => fn ($q) => $q->where('jenis', 'PERKEMBANGAN'),
                'laporan as ada_evaluasi' => fn ($q) => $q->where('jenis', 'EVALUASI'),
            ])
            ->orderBy('tgl_selesai')->get()
            ->map(fn ($p) => [
                'penugasan_id' => $p->id,
                'kode' => $p->kode(),
                'tawna' => $p->tawna->nama_lengkap,
                'unit_kerja' => $p->unitKerja->nama,
                'tgl_selesai' => $p->tgl_selesai->format('Y-m-d'),
                'perkembangan' => (bool) $p->ada_perkembangan,
                'evaluasi' => (bool) $p->ada_evaluasi,
            ]);

        return Inertia::render('Laporan/Index', [
            'laporan' => $laporan,
            'kepatuhan' => $kepatuhan,
            'boleh' => ['unggah' => $u->adalah(Peran::OPERATOR_UK), 'terima' => $u->adalah(Peran::VERIFIKATOR_UNOR)],
        ]);
    }

    public function create(Request $request): Response
    {
        $u = $request->user();
        abort_unless($u->adalah(Peran::OPERATOR_UK), 403);

        return Inertia::render('Laporan/Form', [
            'penugasan' => Penugasan::dalamCakupan($u)->whereIn('status', [StatusPenugasan::AKTIF, StatusPenugasan::BERAKHIR])
                ->with('tawna')->get()->map(fn ($p) => [
                    'value' => $p->id, 'label' => $p->tawna->nama_lengkap.' · '.$p->kode(),
                    'tgl_mulai' => $p->tgl_mulai->format('Y-m-d'), 'tgl_selesai' => $p->tgl_selesai->format('Y-m-d'),
                ]),
            'pilih' => $request->integer('penugasan') ?: null,
            'jenis' => $request->string('jenis')->toString() ?: 'EVALUASI',
        ]);
    }

    public function store(Request $request, LaporanService $svc): RedirectResponse
    {
        $data = $request->validate([
            'penugasan_id' => 'required|integer',
            'jenis' => ['required', Rule::in(['PERKEMBANGAN', 'EVALUASI'])],
            'periode_mulai' => 'required|date',
            'periode_selesai' => 'required|date|after:periode_mulai',
            'tgl_pengesahan' => 'required|date',
            'ringkasan_tugas' => 'nullable|required_if:jenis,EVALUASI|string|max:5000',
            'capaian' => 'nullable|required_if:jenis,EVALUASI|string|max:5000',
            'perkembangan_proyek' => 'nullable|required_if:jenis,EVALUASI|string|max:5000',
            'alih_pengetahuan' => 'nullable|required_if:jenis,EVALUASI|string|max:5000',
            'saran' => 'nullable|string|max:5000',
            'rekomendasi' => ['nullable', 'required_if:jenis,EVALUASI', Rule::in(['LANJUT', 'AKHIRI'])],
            'justifikasi_perpanjangan' => 'nullable|required_if:rekomendasi,LANJUT|string|max:5000',
            'berkas' => BerkasService::aturan(),
        ]);
        $p = Penugasan::dalamCakupan($request->user())->findOrFail($data['penugasan_id']);
        $svc->simpan($p, $data, $request->file('berkas'), $request->user());

        return redirect('/laporan')->with('sukses', 'Laporan disimpan.');
    }

    public function terima(Request $request, int $id, LaporanService $svc): RedirectResponse
    {
        $l = Laporan::dalamCakupan($request->user())->findOrFail($id);
        $svc->terima($l, $request->user());

        return back()->with('sukses', 'Laporan evaluasi diterima.');
    }
}
