<?php

namespace App\Http\Controllers;

use App\Enums\JenisPermohonan;
use App\Enums\Peran;
use App\Enums\StatusPenugasan;
use App\Enums\StatusPermohonan;
use App\Models\DokumenPermohonan;
use App\Models\Penugasan;
use App\Models\Permohonan;
use App\Models\TahapPermohonan;
use App\Models\VarianLayanan;
use App\Services\BerkasService;
use App\Services\KalenderKerja;
use App\Services\PermohonanService;
use App\Services\RekapService;
use App\Services\SlaService;
use App\Services\SyaratDokumenService;
use App\Services\TahapKlService;
use App\Services\VarianResolver;
use App\Services\WorkflowService;
use App\Support\Opsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Permohonan (F-03), alur kerja (F-05), dan tahap K/L (F-06). */
class PermohonanController extends Controller
{
    public function index(Request $request, RekapService $rekap, KalenderKerja $kalender): Response
    {
        $u = $request->user();
        $f = $request->only('q', 'status', 'varian', 'sla', 'antrian');
        $hariIni = $kalender->hariIni()->format('Y-m-d');

        $q = Permohonan::dalamCakupan($u)->with('penugasan.tawna.negara', 'penugasan.unitKerja.unitOrganisasi', 'varian', 'tahap');
        match ($f['antrian'] ?? null) {
            'unor' => $q->where('status', StatusPermohonan::MENUNGGU_UNOR),
            'biro' => $q->whereIn('status', [StatusPermohonan::MENUNGGU_VERIFIKASI, StatusPermohonan::DIPROSES_KL]),
            default => null,
        };
        if (! empty($f['status'])) {
            $f['status'] === 'BERJALAN'
                ? $q->whereIn('status', StatusPermohonan::berjalan())
                : $q->where('status', $f['status']);
        }
        if (! empty($f['varian'])) {
            $q->where('varian_kode', $f['varian']);
        }
        if (($f['sla'] ?? null) === 'TERLAMBAT') {
            $q->where('status', StatusPermohonan::DIPROSES_KL)->whereDate('sla_batas', '<', $hariIni);
        } elseif (($f['sla'] ?? null) === 'MENDEKATI') {
            $q->where('status', StatusPermohonan::DIPROSES_KL)->whereDate('sla_batas', '>=', $hariIni)
                ->whereDate('sla_batas', '<=', $kalender->tambahHariKerja($kalender->hariIni(), config('tawna.sla_mendekati_hk') - 1)->format('Y-m-d'));
        }
        if ($cari = trim($f['q'] ?? '')) {
            $q->where(fn ($w) => $w->where('nomor', 'like', "%{$cari}%")
                ->orWhereHas('penugasan.tawna', fn ($t) => $t->where('nama_lengkap', 'like', "%{$cari}%")));
        }

        return Inertia::render('Permohonan/Index', [
            'data' => $q->latest('id')->paginate(20)->withQueryString()->through(fn ($p) => $rekap->barisPermohonan($p)),
            'filter' => $f,
            'opsi' => [
                'status' => StatusPermohonan::opsi(),
                'varian' => VarianLayanan::orderBy('kode')->get(['kode', 'nama'])->map(fn ($v) => ['value' => $v->kode, 'label' => $v->kode.' '.$v->nama]),
            ],
            'bolehBuat' => $u->pengaju(),
        ]);
    }

    public function create(Request $request, VarianResolver $resolver, SyaratDokumenService $syarat): Response
    {
        $u = $request->user();
        if (! $u->pengaju()) {
            abort(403);
        }

        $penugasan = Penugasan::dalamCakupan($u)
            ->whereIn('status', [StatusPenugasan::DRAF, StatusPenugasan::AKTIF, StatusPenugasan::BERAKHIR])
            ->whereDoesntHave('permohonanBerjalan')
            ->with('tawna.negara', 'unitKerja', 'kerjaSama.mitra')
            ->withExists(['laporan as ada_evaluasi_lanjut' => fn ($q) => $q->where('jenis', 'EVALUASI')->where('rekomendasi', 'LANJUT')])
            ->get()
            ->map(fn (Penugasan $p) => [
                'id' => $p->id,
                'label' => $p->tawna->nama_lengkap.' · '.$p->kode().' · s.d. '.$p->tgl_selesai->format('d-m-Y'),
                'kode' => $p->kode(),
                'status' => $p->status->value,
                'tawna' => $p->tawna->nama_lengkap,
                'negara' => $p->tawna->negara?->nama,
                'jenis_paspor' => $p->tawna->jenis_paspor,
                'paspor_berlaku_sampai' => $p->tawna->paspor_berlaku_sampai->format('Y-m-d'),
                'unit_kerja' => $p->unitKerja->nama,
                'kerja_sama' => $p->kerjaSama->judul,
                'mitra' => $p->kerjaSama->mitra->nama,
                'tgl_selesai' => $p->tgl_selesai->format('Y-m-d'),
                'ada_evaluasi_lanjut' => (bool) $p->ada_evaluasi_lanjut,
                'varian' => collect(JenisPermohonan::cases())->mapWithKeys(fn ($j) => [$j->value => $resolver->untukPenugasan($p, $j)]),
            ]);

        $varian = VarianLayanan::with('tahap')->orderBy('kode')->get()->mapWithKeys(fn ($v) => [$v->kode => [
            'kode' => $v->kode,
            'nama' => $v->nama,
            'sla_hk' => $v->sla_hk,
            'skema' => Opsi::skemaLabel($v->skema_kode),
            'tahap' => $v->tahap->map(fn ($t) => Opsi::instansiLabel($t->instansi).' ('.$t->nama_tahap.')'),
            'dokumen' => $syarat->pratinjau($v->kode),
        ]]);

        return Inertia::render('Permohonan/Create', [
            'penugasan' => $penugasan,
            'varian' => $varian,
            'pilih' => $request->integer('penugasan') ?: null,
            'jalur' => $u->peran === Peran::VERIFIKATOR_UNOR ? 'UNOR' : 'UNIT_KERJA',
        ]);
    }

    public function store(Request $request, PermohonanService $svc): RedirectResponse
    {
        $data = $request->validate([
            'penugasan_id' => 'required|integer',
            'jenis' => ['required', Rule::enum(JenisPermohonan::class)],
            'sudah_keluar_indonesia' => 'boolean',
        ]);
        $penugasan = Penugasan::dalamCakupan($request->user())->findOrFail($data['penugasan_id']);
        $p = $svc->buat($request->user(), $penugasan, JenisPermohonan::from($data['jenis']), (bool) ($data['sudah_keluar_indonesia'] ?? false));

        return redirect("/permohonan/{$p->id}")->with('sukses', 'Draf permohonan dibuat. Unggah dokumen kelengkapan.');
    }

    public function show(Request $request, int $id, WorkflowService $wf, SlaService $sla, PermohonanService $svc): Response
    {
        $u = $request->user();
        $p = Permohonan::dalamCakupan($u)->with([
            'varian', 'pembuat', 'penugasan.tawna.negara', 'penugasan.unitKerja.unitOrganisasi', 'penugasan.kerjaSama.mitra',
            'dokumen.jenisDokumen', 'dokumen.berkas', 'tahap.tahapVarian', 'tahap.berkas', 'riwayat.pelaku.unitKerja', 'riwayat.pelaku.unitOrganisasi',
        ])->findOrFail($id);

        $bolehUbah = false;
        try {
            $svc->pastikanPengajuDapatMengubah($p, $u);
            $bolehUbah = true;
        } catch (\Throwable) {
        }

        $t7 = $p->riwayat->firstWhere('kode_transisi', 'T7');
        $tw = $p->penugasan->tawna;

        return Inertia::render('Permohonan/Show', [
            'permohonan' => [
                'id' => $p->id,
                'nomor' => $p->nomorTampil(),
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'jalur' => $p->jalur_pengajuan,
                'jenis' => $p->varian->jenis_permohonan->value,
                'jenis_label' => $p->varian->jenis_permohonan->label(),
                'varian' => ['kode' => $p->varian_kode, 'nama' => $p->varian->nama, 'sla_hk' => $p->varian->sla_hk,
                    'skema' => Opsi::skemaLabel($p->varian->skema_kode)],
                'tgl_dikirim' => $p->tgl_dikirim?->toIso8601String(),
                'tgl_lengkap' => $p->tgl_lengkap?->format('Y-m-d'),
                'sla_batas' => $p->sla_batas?->format('Y-m-d'),
                'alasan_tolak' => $p->alasan_tolak,
                'sudah_keluar_indonesia' => $p->sudah_keluar_indonesia,
                'pembuat' => $p->pembuat->nama,
                'penanggung_jawab' => $t7?->pelaku?->nama,
                'sla' => $sla->ringkasan($p),
            ],
            'penugasan' => [
                'id' => $p->penugasan->id,
                'kode' => $p->penugasan->kode(),
                'tawna_id' => $tw->id,
                'tawna' => $tw->nama_lengkap,
                'negara' => $tw->negara?->nama,
                'jenis_paspor' => $tw->jenis_paspor,
                'paspor' => $tw->pasporSamar(),
                'unit_kerja' => $p->penugasan->unitKerja->nama,
                'unor' => $p->penugasan->unitKerja->unitOrganisasi->nama,
                'kerja_sama' => $p->penugasan->kerjaSama->judul,
                'mitra' => $p->penugasan->kerjaSama->mitra->nama,
                'jabatan' => $p->penugasan->jabatan,
                'tgl_mulai' => $p->penugasan->tgl_mulai->format('Y-m-d'),
                'tgl_selesai' => $p->penugasan->tgl_selesai->format('Y-m-d'),
            ],
            'dokumen' => $p->dokumen->sortBy(fn ($d) => [$d->status_syarat === 'WAJIB' ? 0 : 1, $d->jenisDokumen->kode])->values()
                ->map(fn (DokumenPermohonan $d) => [
                    'id' => $d->id,
                    'kode' => $d->jenisDokumen->kode,
                    'nama' => $d->jenisDokumen->nama,
                    'keterangan' => $d->jenisDokumen->keterangan,
                    'sifat' => $d->status_syarat,
                    'berkas' => $d->berkas?->ringkas(),
                    'verifikasi' => $d->status_verifikasi,
                    'catatan' => $d->catatan_verifikasi,
                ]),
            'tahap' => $p->tahap->map(fn (TahapPermohonan $t) => [
                'id' => $t->id,
                'urutan' => $t->urutan,
                'nama' => $t->tahapVarian->nama_tahap,
                'instansi' => Opsi::instansiLabel($t->tahapVarian->instansi),
                'jenis_izin' => $t->tahapVarian->jenis_izin,
                'status' => $t->status->value,
                'tgl_ajuan' => $t->tgl_ajuan?->format('Y-m-d'),
                'no_registrasi' => $t->no_registrasi,
                'tgl_terbit' => $t->tgl_terbit?->format('Y-m-d'),
                'no_dokumen' => $t->no_dokumen,
                'berlaku_mulai' => $t->berlaku_mulai?->format('Y-m-d'),
                'berlaku_sampai' => $t->berlaku_sampai?->format('Y-m-d'),
                'catatan' => $t->catatan,
                'berkas' => $t->berkas?->ringkas(),
                'durasi_hk' => $sla->durasiTahap($t),
            ]),
            'riwayat' => $p->riwayat->map(fn ($r) => [
                'kode' => $r->kode_transisi,
                'ke' => StatusPermohonan::from($r->status_ke)->label(),
                'status_ke' => $r->status_ke,
                'oleh' => $r->pelaku->nama,
                'uraian' => $r->pelaku->uraianPeran(),
                'catatan' => $r->catatan,
                'waktu' => $r->created_at->toIso8601String(),
            ]),
            'aksi' => $wf->aksiTersedia($p, $u),
            'boleh' => [
                'unggah' => $bolehUbah,
                'verifikasi' => $u->adalah(Peran::OPERATOR_BIRO) && $p->status === StatusPermohonan::MENUNGGU_VERIFIKASI,
                'catat_tahap' => $u->adalah(Peran::OPERATOR_BIRO) && $p->status === StatusPermohonan::DIPROSES_KL,
            ],
        ]);
    }

    public function unggah(Request $request, int $id, int $dokId, PermohonanService $svc): RedirectResponse
    {
        $request->validate(['berkas' => BerkasService::aturan()]);
        $p = Permohonan::dalamCakupan($request->user())->findOrFail($id);
        $dok = $p->dokumen()->findOrFail($dokId);
        $svc->unggahDokumen($p, $dok, $request->file('berkas'), $request->user());

        return back()->with('sukses', 'Berkas diunggah.');
    }

    public function keluar(Request $request, int $id, PermohonanService $svc): RedirectResponse
    {
        $data = $request->validate(['sudah_keluar_indonesia' => 'required|boolean']);
        $p = Permohonan::dalamCakupan($request->user())->findOrFail($id);
        $svc->ubahSudahKeluar($p, $data['sudah_keluar_indonesia'], $request->user());

        return back();
    }

    public function transisi(Request $request, int $id, WorkflowService $wf): RedirectResponse
    {
        $data = $request->validate([
            'aksi' => ['required', Rule::in(array_keys(WorkflowService::LABEL_AKSI))],
            'catatan' => 'nullable|string|max:2000',
        ]);
        $p = Permohonan::dalamCakupan($request->user())->findOrFail($id);
        $p = $wf->jalankan($p, $data['aksi'], $request->user(), $data['catatan'] ?? null);

        return back()->with('sukses', 'Status permohonan: '.$p->status->label().'.');
    }

    public function verifikasi(Request $request, int $id, int $dokId, PermohonanService $svc): RedirectResponse
    {
        $data = $request->validate([
            'hasil' => ['required', Rule::in(['SESUAI', 'PERLU_PERBAIKAN'])],
            'catatan' => 'nullable|string|max:1000',
        ]);
        $p = Permohonan::dalamCakupan($request->user())->findOrFail($id);
        $svc->verifikasiDokumen($p, $p->dokumen()->findOrFail($dokId), $data['hasil'], $data['catatan'] ?? null, $request->user());

        return back();
    }

    public function tahap(Request $request, int $id, int $tahapId, TahapKlService $svc): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['BELUM_DIMULAI', 'DIAJUKAN', 'TERBIT', 'DITOLAK'])],
            'tgl_ajuan' => 'nullable|date',
            'no_registrasi' => 'nullable|string|max:100',
            'tgl_terbit' => 'nullable|date',
            'no_dokumen' => 'nullable|string|max:100',
            'berlaku_mulai' => 'nullable|date',
            'berlaku_sampai' => 'nullable|date',
            'catatan' => 'nullable|string|max:2000',
            'berkas' => BerkasService::aturan(false),
        ]);
        $p = Permohonan::dalamCakupan($request->user())->findOrFail($id);
        $t = $p->tahap()->findOrFail($tahapId);
        $svc->catat($p, $t, $data, $request->user(), $request->file('berkas'));

        return back()->with('sukses', "Tahap {$t->urutan} dicatat.");
    }
}
