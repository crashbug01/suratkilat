<?php

declare(strict_types=1);

use App\Services\Security\CspPolicy;

it('menghasilkan kebijakan dasar yang ketat tanpa pihak ketiga', function () {
    $directives = (new CspPolicy)->directives();

    expect($directives['default-src'])->toBe(["'self'"])
        ->and($directives['script-src'])->toBe(["'self'"])
        ->and($directives['object-src'])->toBe(["'none'"])
        ->and($directives['frame-src'])->toBe(["'none'"])
        ->and($directives['frame-ancestors'])->toBe(["'none'"])
        ->and($directives['base-uri'])->toBe(["'self'"])
        ->and($directives['form-action'])->toBe(["'self'"])
        ->and($directives['connect-src'])->toBe(["'self'"])
        ->and($directives['img-src'])->toBe(["'self'", 'data:']);
});

it('tidak pernah mengizinkan skrip inline atau sumber wildcard pada script-src', function () {
    foreach ([[false, false, false], [true, false, false], [true, true, false], [true, true, true]] as [$eval, $ga, $ads]) {
        $script = (new CspPolicy(allowEval: $eval, ga4: $ga, adsense: $ads))->directives()['script-src'];

        expect($script)->not->toContain("'unsafe-inline'")
            ->and($script)->not->toContain('*')
            ->and($script)->not->toContain('https:')
            ->and($script)->not->toContain('data:');
    }
});

it('menambahkan unsafe-eval hanya bila diminta', function () {
    expect((new CspPolicy(allowEval: true))->directives()['script-src'])->toContain("'unsafe-eval'")
        ->and((new CspPolicy(allowEval: false))->directives()['script-src'])->not->toContain("'unsafe-eval'");
});

it('menambahkan domain Google Tag hanya bila GA4 aktif', function () {
    $with = (new CspPolicy(ga4: true))->directives();
    $without = (new CspPolicy(ga4: false))->directives();

    expect($with['script-src'])->toContain('https://www.googletagmanager.com')
        ->and($with['connect-src'])->toContain('https://*.google-analytics.com')
        ->and($with['img-src'])->toContain('https://*.googletagmanager.com')
        ->and($without['script-src'])->not->toContain('https://www.googletagmanager.com');
});

it('menandai kebijakan sebagai tidak dapat di-enforce bila AdSense aktif', function () {
    expect((new CspPolicy)->isEnforceable())->toBeTrue()
        ->and((new CspPolicy(ga4: true, allowEval: true))->isEnforceable())->toBeTrue()
        ->and((new CspPolicy(adsense: true))->isEnforceable())->toBeFalse();
});

it('menyusun nilai header dengan format yang benar', function () {
    $header = (new CspPolicy(reportUri: '/csp-report'))->toHeaderValue();

    expect($header)->toContain("default-src 'self'")
        ->and($header)->toContain("script-src 'self'; ")
        ->and($header)->toContain("style-src 'self' 'unsafe-inline'")
        ->and($header)->toContain("frame-ancestors 'none'")
        ->and($header)->toContain('upgrade-insecure-requests; ')
        ->and($header)->toContain('report-uri /csp-report')
        ->and(str_ends_with($header, ';'))->toBeFalse()
        ->and(str_contains($header, "\n"))->toBeFalse();
});

it('dapat menonaktifkan upgrade-insecure-requests dan report-uri', function () {
    $header = (new CspPolicy(upgradeInsecureRequests: false))->toHeaderValue();

    expect($header)->not->toContain('upgrade-insecure-requests')
        ->and($header)->not->toContain('report-uri');
});
