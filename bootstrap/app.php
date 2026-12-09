<?php

declare(strict_types=1);

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 1) Header keamanan (CSP, HSTS, X-Frame-Options, dll.) untuk semua respons.
        $middleware->append(SecurityHeaders::class);

        // 2) Laporan pelanggaran CSP dikirim browser tanpa token CSRF.
        $middleware->validateCsrfTokens(except: ['csp-report']);

        // 3) HANYA bila aplikasi berada di belakang proxy lain yang mengakhiri TLS atau meneruskan IP lewat
        //    X-Forwarded-* (mis. Cloudflare langsung ke aplikasi tanpa Nginx yang mengatur real_ip). Tanpa ini,
        //    $request->ip() (pembatas laju, kelayakan iklan) dan skema https (HSTS, canonical, sitemap) bisa salah.
        //    Pakai '*' hanya bila server asal TIDAK dapat dijangkau langsung dari internet (firewall hanya
        //    mengizinkan Cloudflare/proxy Anda); bila tidak, daftarkan IP proxy secara eksplisit.
        // $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
