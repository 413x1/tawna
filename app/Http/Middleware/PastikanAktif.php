<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Pengguna yang dinonaktifkan admin langsung keluar pada permintaan berikutnya. */
class PastikanAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->aktif) {
            Auth::logout();
            $request->session()->invalidate();

            return redirect('/login')->with('galat', 'Akun Anda dinonaktifkan.');
        }

        return $next($request);
    }
}
