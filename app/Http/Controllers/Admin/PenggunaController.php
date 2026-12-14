<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Peran;
use App\Http\Controllers\Controller;
use App\Models\UnitKerja;
use App\Models\User;
use App\Support\Opsi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/** Kelola pengguna dan peran (KF-01.02). */
class PenggunaController extends Controller
{
    public function index(Request $request): Response
    {
        $q = $request->string('q')->toString();

        return Inertia::render('Admin/Pengguna', [
            'data' => User::with('unitKerja', 'unitOrganisasi')
                ->when($q, fn ($w) => $w->where(fn ($x) => $x->where('nama', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('nip', 'like', "%{$q}%")))
                ->when($request->string('peran')->toString(), fn ($w, $p) => $w->where('peran', $p))
                ->orderBy('nama')->paginate(25)->withQueryString()
                ->through(fn (User $u) => [
                    ...$u->only('id', 'nip', 'nama', 'email', 'unit_organisasi_id', 'unit_kerja_id', 'aktif'),
                    'peran' => $u->peran->value,
                    'peran_label' => $u->peran->label(),
                    'unit' => $u->unitKerja?->nama ?? $u->unitOrganisasi?->nama,
                    'last_login_at' => $u->last_login_at?->toIso8601String(),
                ]),
            'filter' => $request->only('q', 'peran'),
            'opsi' => ['peran' => Peran::opsi(), 'unor' => Opsi::unor(), 'unit_kerja' => Opsi::unitKerja()],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);
        User::create($data);

        return back()->with('sukses', 'Pengguna dibuat.');
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $u = User::findOrFail($id);
        $data = $this->validasi($request, $u);
        if (empty($data['password_hash'])) {
            unset($data['password_hash']);
        }
        if ($u->id === $request->user()->id && ! $data['aktif']) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }
        $u->update($data);

        return back()->with('sukses', 'Pengguna disimpan.');
    }

    private function validasi(Request $request, ?User $u): array
    {
        $data = $request->validate([
            'nip' => ['nullable', 'digits_between:8,18', Rule::unique('pengguna', 'nip')->ignore($u?->id)],
            'nama' => 'required|string|max:150',
            'email' => ['required', 'email', 'max:150', Rule::unique('pengguna', 'email')->ignore($u?->id)],
            'peran' => ['required', Rule::enum(Peran::class)],
            'unit_organisasi_id' => 'nullable|required_if:peran,VERIFIKATOR_UNOR|exists:unit_organisasi,id',
            'unit_kerja_id' => 'nullable|required_if:peran,OPERATOR_UK|exists:unit_kerja,id',
            'aktif' => 'boolean',
            'password' => [$u ? 'nullable' : 'required', Password::min(12)->letters()->numbers()],
        ]);

        // Konsistensi cakupan: Operator UK ikut Unor induk unit kerjanya; peran lain tanpa unit kerja.
        if ($data['peran'] === Peran::OPERATOR_UK->value) {
            $data['unit_organisasi_id'] = UnitKerja::find($data['unit_kerja_id'])->unit_organisasi_id;
        } else {
            $data['unit_kerja_id'] = null;
            if (! in_array($data['peran'], [Peran::VERIFIKATOR_UNOR->value, Peran::PIMPINAN->value], true)) {
                $data['unit_organisasi_id'] = null;
            }
        }
        $data['password_hash'] = $data['password'] ?? null;
        unset($data['password']);
        $data['aktif'] = (bool) ($data['aktif'] ?? true);

        return $data;
    }
}
