<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Profil dan kata sandi akun lokal (KF-01.05). */
class ProfilController extends Controller
{
    public function edit(Request $request): Response
    {
        return Inertia::render('Profil', ['pengguna' => $request->user()->only('nama', 'email', 'nip')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['nama' => 'required|string|max:150']);
        $request->user()->update($data);

        return back()->with('sukses', 'Profil disimpan.');
    }

    public function sandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sandi_lama' => 'required|string',
            'sandi_baru' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        if (! Hash::check($data['sandi_lama'], $request->user()->password_hash)) {
            throw ValidationException::withMessages(['sandi_lama' => 'Kata sandi lama salah.']);
        }
        $request->user()->update(['password_hash' => $data['sandi_baru']]);

        return back()->with('sukses', 'Kata sandi diubah.');
    }
}
