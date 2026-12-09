<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Services\Security\CspPolicy;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons (S6-03, PRD 12): CSP, HSTS, X-Frame-Options,
 * X-Content-Type-Options, Referrer-Policy, dan Permissions-Policy.
 */
final class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('X-Content-Type-Options', 'nosniff');
        $headers->set('X-Frame-Options', 'DENY');
        $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), accelerometer=(), gyroscope=(), magnetometer=()');

        if ($this->shouldSendHsts($request)) {
            $value = 'max-age='.max(0, (int) config('security.hsts.max_age'));
            if (config('security.hsts.include_subdomains')) {
                $value .= '; includeSubDomains';
            }
            $headers->set('Strict-Transport-Security', $value);
        }

        $this->applyCsp($request, $response);

        return $response;
    }

    private function shouldSendHsts(Request $request): bool
    {
        return (bool) config('security.hsts.enabled')
            && app()->environment('production')
            && $request->isSecure();
    }

    private function applyCsp(Request $request, Response $response): void
    {
        $mode = (string) config('security.csp.mode');
        if (! in_array($mode, ['report-only', 'enforce'], true)) {
            return;
        }

        $policy = new CspPolicy(
            // Halaman Livewire (ditandai controller) memakai build Alpine standar kecuali csp_safe aktif.
            allowEval: (bool) $request->attributes->get('csp.livewire', false) && ! config('livewire.csp_safe', false),
            ga4: filled(config('site.analytics.ga4')),
            adsense: filled(config('site.adsense.client')),
            upgradeInsecureRequests: $request->isSecure(),
            reportUri: (string) config('security.csp.report_uri'),
        );

        $enforce = $mode === 'enforce' && $policy->isEnforceable();
        $response->headers->set(
            $enforce ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only',
            $policy->toHeaderValue(),
        );
    }
}
