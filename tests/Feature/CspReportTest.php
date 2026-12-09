<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;

it('menerima laporan format report-uri dan mencatat bidang yang berguna tanpa query string', function () {
    Log::spy();

    $payload = ['csp-report' => [
        'violated-directive' => 'script-src-elem',
        'blocked-uri' => 'https://evil.example/x.js?token=rahasia#frag',
        'document-uri' => 'https://suratkilat.example/surat-izin-sakit?nama=Rina',
        'source-file' => 'https://suratkilat.example/build/app.js?v=1',
        'isi-lain-yang-tidak-dicatat' => 'jangan dicatat',
    ]];

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], json_encode($payload))->assertNoContent();

    Log::shouldHaveReceived('warning')->once()->withArgs(function (string $message, array $context) {
        return $message === 'csp.violation'
            && $context['blocked-uri'] === 'https://evil.example/x.js'
            && $context['document-uri'] === 'https://suratkilat.example/surat-izin-sakit'
            && $context['source-file'] === 'https://suratkilat.example/build/app.js'
            && ! array_key_exists('isi-lain-yang-tidak-dicatat', $context);
    });
});

it('menerima laporan format Reporting API', function () {
    Log::spy();

    $payload = [['type' => 'csp-violation', 'body' => ['effectiveDirective' => 'x', 'violated-directive' => 'img-src', 'blocked-uri' => 'https://a.example/i.png']]];

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/reports+json'], json_encode($payload))->assertNoContent();

    Log::shouldHaveReceived('warning')->once();
});

it('mengabaikan isi yang bukan laporan tanpa error', function () {
    Log::spy();

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], 'bukan json')->assertNoContent();
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '[]')->assertNoContent();

    Log::shouldNotHaveReceived('warning');
});

it('menolak laporan yang terlalu besar', function () {
    $body = json_encode(['csp-report' => ['blocked-uri' => str_repeat('a', 20000)]]);

    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report', 'HTTP_CONTENT_LENGTH' => (string) strlen($body)], $body)->assertStatus(413);
});

it('memotong nilai yang panjang dan membuang karakter kontrol', function () {
    Log::spy();

    $payload = ['csp-report' => ['violated-directive' => str_repeat('x', 1000)."\x00\n", 'blocked-uri' => 'inline']];
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], json_encode($payload))->assertNoContent();

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $m, array $c) => mb_strlen($c['violated-directive']) === 300 && ! str_contains($c['violated-directive'], "\x00"));
});

it('hanya menerima metode POST dan dibatasi lajunya', function () {
    $this->get('/csp-report')->assertStatus(405);

    for ($i = 0; $i < 30; $i++) {
        $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '{}')->assertNoContent();
    }
    $this->call('POST', '/csp-report', [], [], [], ['CONTENT_TYPE' => 'application/csp-report'], '{}')->assertStatus(429);
});
