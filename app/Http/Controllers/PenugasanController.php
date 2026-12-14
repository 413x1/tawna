<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Models\KerjaSama;
use App\Models\Penugasan;
use App\Models\Tawna;
use App\Models\UnitKerja;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Penugasan TAWNA (KF-02.03, BR-14). */
class PenugasanController extends Controller
{
    public function store(Request $request, int $tawnaId): RedirectResponse
    {
        $u = $request->user();
        if (! $u->pengaju()) {
            abort(403);
        }
        $t = Tawna::dalamCakupan($u)->findOrFail($tawnaId);

        $berjalan = Penugasan::where('tawna_id', $t->id)->whereIn('status', [StatusPenugasan::DRAF, StatusPenugasan::AKTIF])->exists();
        if ($berjalan) {
            throw ValidationException::withMessages(['kerja_sama_id' => 'TAWNA ini masih memiliki penugasan Draf atau Aktif (BR-14).']);
        }

        $data = $this->validasi($request);
        $data['unit_kerja_id'] = $this->unitKerja($u, $data['unit_kerja_id'] ?? null);

        $p = Penugasan::create($data + [
            'tawna_id' => $t->id,
            'status' => StatusPenugasan::DRAF,
            'ditugaskan_oleh' => $u->peran === Peran::VERIFIKATOR_UNOR ? $u->id : null,
            'created_by' => $u->id,
        ]);

        return redirect("/tawna/{$t->id}")->with('sukses', "Penugasan {$p->kode()} dicatat. Buat permohonan Baru untuk memproses izinnya.");
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $u = $request->user();
        if (! $u->pengaju()) {
            abort(403);
        }
        $p = Penugasan::dalamCakupan($u)->findOrFail($id);
        if ($p->status !== StatusPenugasan::DRAF) {
            throw ValidationException::withMessages(['jabatan' => 'Hanya penugasan Draf yang dapat diubah.']);
        }
        $data = $this->validasi($request);
        $data['unit_kerja_id'] = $this->unitKerja($u, $data['unit_kerja_id'] ?? null);
        $p->update($data + ['updated_by' => $u->id]);

        return back()->with('sukses', 'Penugasan disimpan.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'kerja_sama_id' => 'required|exists:kerja_sama,id',
            'unit_kerja_id' => 'nullable|exists:unit_kerja,id',
            'jabatan' => 'required|string|max:150',
            'lokasi' => 'nullable|string|max:200',
            'tgl_mulai' => 'required|date',
            'tgl_selesai' => 'nullable|date|after:tgl_mulai',
        ]);
        // Masa penugasan default 1 tahun (BR-06).
        $data['tgl_selesai'] ??= Carbon::parse($data['tgl_mulai'])->addYear()->subDay()->format('Y-m-d');

        $ks = KerjaSama::findOrFail($data['kerja_sama_id']);
        $unor = $request->user()->unit_organisasi_id ?? $request->user()->unitKerja?->unit_organisasi_id;
        if ($ks->unit_organisasi_id !== $unor) {
            throw ValidationException::withMessages(['kerja_sama_id' => 'Kerja sama bukan milik Unit Organisasi Anda.']);
        }

        return $data;
    }

    /** Operator UK: unit kerjanya sendiri. Verifikator Unor: unit kerja mana pun di unornya. */
    private function unitKerja($u, ?int $id): int
    {
        if ($u->peran === Peran::OPERATOR_UK) {
            return $u->unit_kerja_id;
        }
        $uk = $id ? UnitKerja::find($id) : null;
        if (! $uk || $uk->unit_organisasi_id !== $u->unit_organisasi_id) {
            throw ValidationException::withMessages(['unit_kerja_id' => 'Pilih Unit Kerja di lingkungan Unit Organisasi Anda.']);
        }

        return $uk->id;
    }
}
