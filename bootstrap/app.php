<?php

use App\Http\Middleware\CekPeran;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAktif;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            PastikanAktif::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
            HeaderKeamanan::class,
        ]);
        $middleware->alias(['peran' => CekPeran::class]);
        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/dasbor');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Halaman galat Inertia berbahasa Indonesia untuk 403/404/500 (DPPL 7: format galat).
        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            $kode = $response->getStatusCode();
            if (in_array($kode, [403, 404, 419, 500, 503], true) && ! $request->expectsJson()
                && (! app()->hasDebugModeEnabled() || in_array($kode, [403, 404, 419], true))) {
                if ($kode === 419) {
                    return back()->with('galat', 'Sesi berakhir. Silakan ulangi.');
                }

                return Inertia::render('Galat', ['kode' => $kode, 'pesan' => $kode === 403 ? $e->getMessage() : null])
                    ->toResponse($request)->setStatusCode($kode);
            }

            return $response;
        });
    })->create();
