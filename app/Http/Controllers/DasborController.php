<?php

namespace App\Http\Controllers;

use App\Services\RekapService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DasborController extends Controller
{
    public function __invoke(Request $request, RekapService $rekap): Response
    {
        $u = $request->user();
        $status = $request->string('status')->toString() ?: null;

        return Inertia::render('Dasbor', [
            'ringkasan' => $rekap->ringkasan($u),
            'perluTindakan' => $u->adalah(\App\Enums\Peran::ADMIN) ? [] : $rekap->perluTindakan($u, $status),
            'akanBerakhir' => $rekap->izinAkanBerakhir($u, 90)->take(5)->values(),
            'perStatus' => $rekap->permohonanPerStatus($u),
            'filterStatus' => $status,
        ]);
    }
}
