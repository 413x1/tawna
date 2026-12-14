<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisDokumen;
use App\Models\KerjaSama;
use App\Models\Mitra;
use App\Models\Negara;
use App\Models\UnitKerja;
use App\Models\UnitOrganisasi;
use App\Support\Opsi;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Data master (KF-10.01, KF-10.02): satu controller berbasis definisi untuk Unor, Unit Kerja, negara,
 * mitra/donor, kerja sama, dan jenis dokumen. Data master tidak dihapus; gunakan kolom aktif bila ada.
 */
class MasterController extends Controller
{
    private function definisi(): array
    {
        return [
            'unit-organisasi' => [
                'judul' => 'Unit Organisasi', 'model' => UnitOrganisasi::class, 'urut' => 'nama',
                'kolom' => [
                    ['nama' => 'kode', 'label' => 'Kode', 'tipe' => 'text', 'aturan' => fn ($id) => ['required', 'max:20', Rule::unique('unit_organisasi', 'kode')->ignore($id)]],
                    ['nama' => 'nama', 'label' => 'Nama', 'tipe' => 'text', 'aturan' => ['required', 'max:200']],
                    ['nama' => 'aktif', 'label' => 'Aktif', 'tipe' => 'bool', 'aturan' => ['boolean']],
                ],
            ],
            'unit-kerja' => [
                'judul' => 'Unit Kerja', 'model' => UnitKerja::class, 'urut' => 'nama', 'with' => ['unitOrganisasi'],
                'kolom' => [
                    ['nama' => 'unit_organisasi_id', 'label' => 'Unit Organisasi', 'tipe' => 'select', 'opsi' => fn () => Opsi::unor(), 'aturan' => ['required', 'exists:unit_organisasi,id'], 'tampil' => 'unitOrganisasi.nama'],
                    ['nama' => 'kode', 'label' => 'Kode', 'tipe' => 'text', 'aturan' => fn ($id) => ['required', 'max:30', Rule::unique('unit_kerja', 'kode')->ignore($id)]],
                    ['nama' => 'nama', 'label' => 'Nama', 'tipe' => 'text', 'aturan' => ['required', 'max:200']],
                    ['nama' => 'alamat', 'label' => 'Alamat', 'tipe' => 'textarea', 'aturan' => ['nullable', 'max:1000']],
                    ['nama' => 'aktif', 'label' => 'Aktif', 'tipe' => 'bool', 'aturan' => ['boolean']],
                ],
            ],
            'negara' => [
                'judul' => 'Negara', 'model' => Negara::class, 'urut' => 'nama', 'kunci' => 'kode',
                'kolom' => [
                    ['nama' => 'kode', 'label' => 'Kode ISO', 'tipe' => 'text', 'aturan' => fn ($id) => ['required', 'size:2', 'alpha', Rule::unique('negara', 'kode')->ignore($id, 'kode')]],
                    ['nama' => 'nama', 'label' => 'Nama', 'tipe' => 'text', 'aturan' => ['required', 'max:100']],
                ],
            ],
            'mitra' => [
                'judul' => 'Mitra / donor', 'model' => Mitra::class, 'urut' => 'nama', 'with' => ['negara'],
                'kolom' => [
                    ['nama' => 'nama', 'label' => 'Nama', 'tipe' => 'text', 'aturan' => ['required', 'max:200']],
                    ['nama' => 'jenis', 'label' => 'Jenis', 'tipe' => 'select', 'opsi' => fn () => [
                        ['value' => 'NEGARA', 'label' => 'Negara'], ['value' => 'LEMBAGA', 'label' => 'Lembaga'], ['value' => 'BADAN_USAHA', 'label' => 'Badan usaha']],
                        'aturan' => ['required', Rule::in(['NEGARA', 'LEMBAGA', 'BADAN_USAHA'])]],
                    ['nama' => 'negara_kode', 'label' => 'Negara', 'tipe' => 'select', 'opsi' => fn () => Opsi::negara(), 'aturan' => ['nullable', 'exists:negara,kode'], 'tampil' => 'negara.nama'],
                ],
            ],
            'kerja-sama' => [
                'judul' => 'Kerja sama', 'model' => KerjaSama::class, 'urut' => 'judul', 'with' => ['mitra', 'unitOrganisasi'],
                'kolom' => [
                    ['nama' => 'judul', 'label' => 'Judul proyek', 'tipe' => 'text', 'aturan' => ['required', 'max:300']],
                    ['nama' => 'mitra_id', 'label' => 'Mitra', 'tipe' => 'select', 'opsi' => fn () => Mitra::orderBy('nama')->get()->map(fn ($m) => ['value' => $m->id, 'label' => $m->nama])->all(), 'aturan' => ['required', 'exists:mitra,id'], 'tampil' => 'mitra.nama'],
                    ['nama' => 'unit_organisasi_id', 'label' => 'Unor pelaksana', 'tipe' => 'select', 'opsi' => fn () => Opsi::unor(), 'aturan' => ['required', 'exists:unit_organisasi,id'], 'tampil' => 'unitOrganisasi.nama'],
                    ['nama' => 'nomor_dokumen', 'label' => 'Nomor dokumen', 'tipe' => 'text', 'aturan' => ['nullable', 'max:100']],
                    ['nama' => 'skema', 'label' => 'Skema', 'tipe' => 'select', 'opsi' => fn () => [['value' => 'G2G', 'label' => 'G to G'], ['value' => 'B2G', 'label' => 'B to G']], 'aturan' => ['required', Rule::in(['G2G', 'B2G'])]],
                    ['nama' => 'colombo_plan_jica', 'label' => 'Colombo Plan-JICA', 'tipe' => 'bool', 'aturan' => ['boolean']],
                    ['nama' => 'tgl_mulai', 'label' => 'Mulai', 'tipe' => 'date', 'aturan' => ['nullable', 'date']],
                    ['nama' => 'tgl_selesai', 'label' => 'Selesai', 'tipe' => 'date', 'aturan' => ['nullable', 'date', 'after_or_equal:tgl_mulai']],
                ],
            ],
            'jenis-dokumen' => [
                'judul' => 'Jenis dokumen', 'model' => JenisDokumen::class, 'urut' => 'kode',
                'kolom' => [
                    ['nama' => 'kode', 'label' => 'Kode', 'tipe' => 'text', 'aturan' => fn ($id) => ['required', 'max:10', Rule::unique('jenis_dokumen', 'kode')->ignore($id)]],
                    ['nama' => 'nama', 'label' => 'Nama', 'tipe' => 'text', 'aturan' => ['required', 'max:200']],
                    ['nama' => 'keterangan', 'label' => 'Keterangan', 'tipe' => 'textarea', 'aturan' => ['nullable', 'max:2000']],
                    ['nama' => 'format_diizinkan', 'label' => 'Format', 'tipe' => 'text', 'aturan' => ['required', 'max:50', 'regex:/^[a-z,]+$/']],
                ],
            ],
        ];
    }

    private function ambil(string $entitas): array
    {
        $d = $this->definisi()[$entitas] ?? abort(404);
        $d['kunci'] ??= 'id';

        return $d;
    }

    public function index(Request $request, string $entitas): Response
    {
        $d = $this->ambil($entitas);
        $cari = $request->string('q')->toString();
        $model = $d['model'];

        $baris = $model::query()->with($d['with'] ?? [])
            ->when($cari, fn ($q) => $q->where($d['urut'], 'like', "%{$cari}%"))
            ->orderBy($d['urut'])->paginate(50)->withQueryString()
            ->through(function (Model $m) use ($d) {
                $r = ['_kunci' => $m->{$d['kunci']}];
                foreach ($d['kolom'] as $k) {
                    $v = $m->{$k['nama']};
                    $r[$k['nama']] = $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : $v;
                    if (isset($k['tampil'])) {
                        $r['_tampil_'.$k['nama']] = data_get($m, $k['tampil']);
                    }
                }

                return $r;
            });

        return Inertia::render('Admin/Master', [
            'entitas' => $entitas,
            'judul' => $d['judul'],
            'daftarEntitas' => collect($this->definisi())->map(fn ($x, $k) => ['key' => $k, 'judul' => $x['judul']])->values(),
            'kolom' => collect($d['kolom'])->map(fn ($k) => [
                'nama' => $k['nama'], 'label' => $k['label'], 'tipe' => $k['tipe'],
                'opsi' => isset($k['opsi']) ? ($k['opsi'])() : null, 'tampil' => isset($k['tampil']),
            ]),
            'data' => $baris,
            'filter' => ['q' => $cari],
        ]);
    }

    public function store(Request $request, string $entitas): RedirectResponse
    {
        $d = $this->ambil($entitas);
        $d['model']::create($this->validasi($request, $d, null));

        return back()->with('sukses', $d['judul'].' ditambahkan.');
    }

    public function update(Request $request, string $entitas, string $kunci): RedirectResponse
    {
        $d = $this->ambil($entitas);
        $m = $d['model']::where($d['kunci'], $kunci)->firstOrFail();
        $m->update($this->validasi($request, $d, $kunci));

        return back()->with('sukses', $d['judul'].' disimpan.');
    }

    private function validasi(Request $request, array $d, ?string $kunci): array
    {
        $aturan = [];
        foreach ($d['kolom'] as $k) {
            $aturan[$k['nama']] = is_callable($k['aturan']) ? ($k['aturan'])($kunci) : $k['aturan'];
        }
        $data = $request->validate($aturan);
        foreach ($d['kolom'] as $k) {
            if ($k['tipe'] === 'bool') {
                $data[$k['nama']] = (bool) ($data[$k['nama']] ?? false);
            }
        }
        if (isset($data['kode']) && $d['kunci'] === 'kode') {
            $data['kode'] = strtoupper($data['kode']);
        }

        return $data;
    }
}
