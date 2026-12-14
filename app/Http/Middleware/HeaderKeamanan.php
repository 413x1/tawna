<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Header keamanan (KNF-04, KNF-07). CSP dan HSTS hanya di luar lingkungan lokal (Vite dev server). */
class HeaderKeamanan
{
    public function handle(Request $request, Closure $next): Response
    {
        $r = $next($request);
        $r->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $r->headers->set('X-Content-Type-Options', 'nosniff');
        $r->headers->set('Referrer-Policy', 'same-origin');
        if (! app()->isLocal() && ! app()->runningUnitTests()) {
            $r->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
            $r->headers->set('Content-Security-Policy',
                "default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-src 'self' blob:; object-src 'none'; base-uri 'self'; form-action 'self'");
        }

        return $r;
    }
}
