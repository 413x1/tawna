<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Pemeriksaan peran: middleware('peran:OPERATOR_BIRO,ADMIN'). 403 bila tidak berhak. */
class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $u = $request->user();
        if (! $u || ! in_array($u->peran->value, $peran, true)) {
            abort(403, 'Peran Anda tidak berhak mengakses fungsi ini.');
        }

        return $next($request);
    }
}
