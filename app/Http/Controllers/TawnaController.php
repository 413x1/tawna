<?php

namespace App\Http\Controllers;

use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Models\Penugasan;
use App\Models\Tawna;
use App\Services\SlaService;
use App\Support\Opsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Register TAWNA (F-02). */
class TawnaController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        $f = $request->only('q', 'negara', 'unor', 'skema', 'status');

        $q = Tawna::dalamCakupan($u)->with(['negara', 'penugasan' => fn ($p) => $p->with('unitKerja.unitOrganisasi', 'kerjaSama')]);
        if ($cari = trim($f['q'] ?? '')) {
            // Nomor paspor terenkripsi: dicari lewat hash (persis); nama lewat LIKE.
            $q->where(fn ($w) => $w->where('nama_lengkap', 'like', "%{$cari}%")->orWhere('no_paspor_hash', Tawna::hashPaspor($cari)));
        }
        if (! empty($f['negara'])) {
            $q->where('kewarganegaraan', $f['negara']);
        }
        if (! empty($f['unor'])) {
            $q->whereHas('penugasan.unitKerja', fn ($k) => $k->where('unit_organisasi_id', $f['unor']));
        }
        if (! empty($f['skema'])) {
            $q->whereHas('penugasan.kerjaSama', fn ($k) => $k->where('skema', $f['skema']));
        }
        if (! empty($f['status'])) {
            $f['status'] === 'TANPA'
                ? $q->doesntHave('penugasan')
                : $q->whereHas('penugasan', fn ($p) => $p->where('status', $f['status']));
        }

        $data = $q->orderBy('nama_lengkap')->paginate(20)->withQueryString()->through(function (Tawna $t) {
            $p = $t->penugasan->first();

            return [
                'id' => $t->id,
                'nama' => $t->nama_lengkap,
                'negara' => $t->negara?->nama,
                'paspor' => $t->pasporSamar(),
                'jenis_paspor' => $t->jenis_paspor,
                'penugasan' => $p ? [
                    'status' => $p->status->value,
                    'unit_kerja' => $p->unitKerja->nama,
                    'unor' => $p->unitKerja->unitOrganisasi->nama,
                    'skema' => $p->kerjaSama->skema,
                    'tgl_selesai' => $p->tgl_selesai->format('Y-m-d'),
                ] : null,
                'peringatan_paspor' => $p && $t->paspor_berlaku_sampai->lt($p->tgl_selesai),
            ];
        });

        return Inertia::render('Tawna/Index', [
            'data' => $data,
            'filter' => $f,
            'opsi' => ['negara' => Opsi::negara(), 'unor' => Opsi::unor($u)],
            'bolehTambah' => $u->pengaju(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Tawna/Form', ['tawna' => null, 'opsi' => ['negara' => Opsi::negara()]]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request);
        $hash = Tawna::hashPaspor($data['no_paspor']);
        $this->cekDuplikat($hash, $data['kewarganegaraan']);

        $t = Tawna::create($data + ['no_paspor_hash' => $hash, 'created_by' => $request->user()->id]);

        return redirect("/tawna/{$t->id}")->with('sukses', 'TAWNA ditambahkan. Lanjutkan dengan mencatat penugasan.');
    }

    public function show(Request $request, int $id, SlaService $sla): Response
    {
        $u = $request->user();
        $t = Tawna::dalamCakupan($u)->with('negara')->findOrFail($id);
        $penugasan = Penugasan::dalamCakupan($u)->where('tawna_id', $t->id)
            ->with(['unitKerja.unitOrganisasi', 'kerjaSama.mitra', 'izin', 'permohonan.varian', 'laporan', 'sebelumnya'])
            ->orderByDesc('tgl_mulai')->get();

        return Inertia::render('Tawna/Show', [
            'tawna' => [
                ...$t->only('id', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'kewarganegaraan', 'jenis_paspor',
                    'pendidikan_terakhir', 'keahlian', 'email', 'telepon'),
                'tgl_lahir' => $t->tgl_lahir?->format('Y-m-d'),
                'paspor_berlaku_sampai' => $t->paspor_berlaku_sampai?->format('Y-m-d'),
                'no_paspor' => $t->no_paspor,
                'negara' => $t->negara?->nama,
            ],
            'penugasan' => $penugasan->map(fn (Penugasan $p) => [
                'id' => $p->id,
                'kode' => $p->kode(),
                'status' => $p->status->value,
                'kerja_sama_id' => $p->kerja_sama_id,
                'unit_kerja_id' => $p->unit_kerja_id,
                'jabatan' => $p->jabatan,
                'lokasi' => $p->lokasi,
                'tgl_mulai' => $p->tgl_mulai->format('Y-m-d'),
                'tgl_selesai' => $p->tgl_selesai->format('Y-m-d'),
                'unit_kerja' => $p->unitKerja->nama,
                'unor' => $p->unitKerja->unitOrganisasi->nama,
                'kerja_sama' => $p->kerjaSama->judul,
                'mitra' => $p->kerjaSama->mitra->nama,
                'skema' => $p->kerjaSama->skema.($p->kerjaSama->colombo_plan_jica ? ' Colombo Plan-JICA' : ''),
                'sebelumnya' => $p->sebelumnya?->kode(),
                'peringatan_paspor' => $t->paspor_berlaku_sampai->lt($p->tgl_selesai),
                'izin' => $p->izin->map(fn ($i) => [
                    'id' => $i->id, 'jenis' => $i->jenis_izin, 'nomor' => $i->nomor,
                    'tgl_terbit' => $i->tgl_terbit?->format('Y-m-d'),
                    'berlaku_sampai' => $i->berlaku_sampai?->format('Y-m-d'), 'berkas_id' => $i->berkas_id,
                ]),
                'permohonan' => $p->permohonan->map(fn ($r) => [
                    'id' => $r->id, 'nomor' => $r->nomorTampil(), 'varian' => $r->varian_kode,
                    'jenis' => $r->varian->jenis_permohonan->label(), 'status' => $r->status->value,
                    'status_label' => $r->status->label(),
                ]),
                'laporan' => $p->laporan->map(fn ($l) => [
                    'id' => $l->id, 'jenis' => $l->jenis, 'periode' => $l->periode_mulai->format('Y-m-d').' s.d. '.$l->periode_selesai->format('Y-m-d'),
                    'rekomendasi' => $l->rekomendasi, 'berkas_id' => $l->berkas_id,
                ]),
                'bisa_diubah' => $p->status === StatusPenugasan::DRAF,
            ]),
            'opsi' => [
                'kerja_sama' => Opsi::kerjaSama($u),
                'unit_kerja' => Opsi::unitKerja($u),
            ],
            'boleh' => [
                'ubah' => $u->adalah(Peran::OPERATOR_UK, Peran::VERIFIKATOR_UNOR, Peran::OPERATOR_BIRO),
                'tambah_penugasan' => $u->pengaju() && ! $penugasan->contains(fn ($p) => in_array($p->status, [StatusPenugasan::DRAF, StatusPenugasan::AKTIF], true)),
                'buat_permohonan' => $u->pengaju(),
            ],
        ]);
    }

    public function edit(Request $request, int $id): Response
    {
        $t = Tawna::dalamCakupan($request->user())->findOrFail($id);

        return Inertia::render('Tawna/Form', [
            'tawna' => [
                ...$t->only('id', 'nama_lengkap', 'jenis_kelamin', 'tempat_lahir', 'kewarganegaraan', 'jenis_paspor',
                    'pendidikan_terakhir', 'keahlian', 'email', 'telepon', 'no_paspor'),
                'tgl_lahir' => $t->tgl_lahir?->format('Y-m-d'),
                'paspor_berlaku_sampai' => $t->paspor_berlaku_sampai?->format('Y-m-d'),
            ],
            'opsi' => ['negara' => Opsi::negara()],
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $t = Tawna::dalamCakupan($request->user())->findOrFail($id);
        $data = $this->validasi($request);
        $hash = Tawna::hashPaspor($data['no_paspor']);
        $this->cekDuplikat($hash, $data['kewarganegaraan'], $t->id);
        $t->update($data + ['no_paspor_hash' => $hash, 'updated_by' => $request->user()->id]);

        return redirect("/tawna/{$t->id}")->with('sukses', 'Data TAWNA disimpan.');
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama_lengkap' => 'required|string|max:200',
            'jenis_kelamin' => ['nullable', Rule::in(['L', 'P'])],
            'tempat_lahir' => 'nullable|string|max:100',
            'tgl_lahir' => 'required|date|before:today',
            'kewarganegaraan' => 'required|exists:negara,kode',
            'no_paspor' => 'required|string|max:30|regex:/^[A-Za-z0-9]+$/',
            'jenis_paspor' => ['required', Rule::in(['DINAS', 'UMUM'])],
            'paspor_berlaku_sampai' => 'required|date',
            'pendidikan_terakhir' => 'nullable|string|max:100',
            'keahlian' => 'nullable|string|max:200',
            'email' => 'nullable|email|max:150',
            'telepon' => 'nullable|string|max:30',
        ], [], ['no_paspor' => 'nomor paspor', 'tgl_lahir' => 'tanggal lahir']);
    }

    /** KF-02.02: cegah duplikasi berdasarkan nomor paspor + kewarganegaraan. */
    private function cekDuplikat(string $hash, string $negara, ?int $kecuali = null): void
    {
        $ada = Tawna::withTrashed()->where('no_paspor_hash', $hash)->where('kewarganegaraan', $negara)
            ->when($kecuali, fn ($q) => $q->whereKeyNot($kecuali))->exists();
        if ($ada) {
            throw ValidationException::withMessages(['no_paspor' => 'TAWNA dengan nomor paspor dan kewarganegaraan ini sudah terdaftar.']);
        }
    }
}
