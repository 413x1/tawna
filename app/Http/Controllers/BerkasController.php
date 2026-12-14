<?php

namespace App\Http\Controllers;

use App\Models\Berkas;
use App\Services\BerkasService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Unduh berkas setelah pemeriksaan cakupan (KF-04.03). Berkas dialirkan lewat aplikasi agar
 * kunci SSE-C tidak pernah keluar dari server; setiap unduhan dicatat di log audit.
 */
class BerkasController extends Controller
{
    public function __invoke(Request $request, int $id, BerkasService $svc): StreamedResponse
    {
        $b = Berkas::findOrFail($id);
        if (! $svc->bolehAkses($request->user(), $b)) {
            abort(404);
        }

        return $svc->unduh($b, ! $request->boolean('unduh'));
    }
}
