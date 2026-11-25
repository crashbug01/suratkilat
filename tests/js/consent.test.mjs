import test from 'node:test';
import assert from 'node:assert/strict';
import {
    CONSENT_TTL_MS,
    CONSENT_VERSION,
    adUnitAttributes,
    adsenseSrc,
    ga4Src,
    parseConsent,
    serializeConsent,
    shouldLoadAds,
    shouldLoadAnalytics,
    shouldPrompt,
} from '../../resources/js/consent.js';

const NOW = Date.UTC(2026, 10, 19, 10, 0, 0);

test('menyimpan dan membaca pilihan setuju maupun tolak', () => {
    assert.deepEqual(parseConsent(serializeConsent(true, NOW), NOW), { ads: true, ts: NOW });
    assert.deepEqual(parseConsent(serializeConsent(false, NOW), NOW), { ads: false, ts: NOW });
});

test('menganggap nilai kosong, rusak, atau berbentuk salah sebagai belum memilih', () => {
    for (const raw of [null, undefined, '', 'bukan json', '{}', '[]', 'null', '"teks"', '{"v":1,"ads":"ya","ts":1}', '{"v":1,"ads":true}']) {
        assert.equal(parseConsent(raw, NOW), null, `harus null untuk: ${raw}`);
    }
});

test('menolak versi lain dan pilihan kedaluwarsa', () => {
    const lama = JSON.stringify({ v: CONSENT_VERSION, ads: true, ts: NOW - CONSENT_TTL_MS - 1 });
    const baruSaja = JSON.stringify({ v: CONSENT_VERSION, ads: true, ts: NOW - CONSENT_TTL_MS + 1000 });
    const versiLain = JSON.stringify({ v: CONSENT_VERSION + 1, ads: true, ts: NOW });

    assert.equal(parseConsent(lama, NOW), null);
    assert.notEqual(parseConsent(baruSaja, NOW), null);
    assert.equal(parseConsent(versiLain, NOW), null);
});

test('menolak cap waktu dari masa depan (jam salah atau nilai dimanipulasi)', () => {
    const masaDepan = JSON.stringify({ v: CONSENT_VERSION, ads: true, ts: NOW + 10 * 60_000 });

    assert.equal(parseConsent(masaDepan, NOW), null);
});

test('banner tampil hanya bila belum ada pilihan', () => {
    assert.equal(shouldPrompt(null), true);
    assert.equal(shouldPrompt({ ads: false, ts: NOW }), false);
    assert.equal(shouldPrompt({ ads: true, ts: NOW }), false);
});

test('iklan dimuat hanya bila setuju, ada ID klien, dan negara layak', () => {
    const setuju = { ads: true, ts: NOW };
    const tolak = { ads: false, ts: NOW };

    assert.equal(shouldLoadAds(setuju, 'ca-pub-1', true), true);
    assert.equal(shouldLoadAds(setuju, 'ca-pub-1', false), false);
    assert.equal(shouldLoadAds(setuju, 'ca-pub-1', undefined), false);
    assert.equal(shouldLoadAds(setuju, '', true), false);
    assert.equal(shouldLoadAds(setuju, null, true), false);
    assert.equal(shouldLoadAds(tolak, 'ca-pub-1', true), false);
    assert.equal(shouldLoadAds(null, 'ca-pub-1', true), false);
});

test('analitik dimuat hanya bila setuju dan ID berformat GA4', () => {
    const setuju = { ads: true, ts: NOW };

    assert.equal(shouldLoadAnalytics(setuju, 'G-ABC123XYZ9'), true);
    assert.equal(shouldLoadAnalytics(setuju, ''), false);
    assert.equal(shouldLoadAnalytics(setuju, 'UA-123-1'), false);
    assert.equal(shouldLoadAnalytics(setuju, 'G-abc"><script>'), false);
    assert.equal(shouldLoadAnalytics({ ads: false, ts: NOW }, 'G-ABC123XYZ9'), false);
    assert.equal(shouldLoadAnalytics(null, 'G-ABC123XYZ9'), false);
});

test('URL skrip pihak ketiga di-encode', () => {
    assert.equal(adsenseSrc('ca-pub-123'), 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-123');
    assert.equal(adsenseSrc('a&b=c'), 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=a%26b%3Dc');
    assert.equal(ga4Src('G-ABC'), 'https://www.googletagmanager.com/gtag/js?id=G-ABC');
});

test('atribut unit iklan sesuai format AdSense', () => {
    assert.deepEqual(adUnitAttributes('ca-pub-1', '555'), {
        class: 'adsbygoogle',
        style: 'display:block',
        'data-ad-client': 'ca-pub-1',
        'data-ad-slot': '555',
        'data-ad-format': 'auto',
        'data-full-width-responsive': 'true',
    });
});

test('mengimpor modul di luar browser tidak melempar galat', async () => {
    assert.equal(typeof document, 'undefined');
    const modul = await import('../../resources/js/consent.js');
    assert.equal(typeof modul.initConsent, 'function');
});
