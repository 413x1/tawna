<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Daftar notifikasi (KF-08.02). */
class NotifikasiController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Notifikasi', [
            'data' => Notifikasi::where('pengguna_id', $request->user()->id)->latest('id')->paginate(30)
                ->through(fn ($n) => [
                    'id' => $n->id, 'judul' => $n->judul, 'isi' => $n->isi, 'tautan' => $n->tautan,
                    'dibaca' => (bool) $n->dibaca_at, 'waktu' => $n->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function baca(Request $request, int $id): RedirectResponse
    {
        $n = Notifikasi::where('pengguna_id', $request->user()->id)->findOrFail($id);
        $n->update(['dibaca_at' => $n->dibaca_at ?? now()]);

        return $n->tautan ? redirect($n->tautan) : back();
    }

    public function bacaSemua(Request $request): RedirectResponse
    {
        Notifikasi::where('pengguna_id', $request->user()->id)->whereNull('dibaca_at')->update(['dibaca_at' => now()]);

        return back();
    }
}
