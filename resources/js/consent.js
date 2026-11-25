/**
 * Persetujuan cookie untuk iklan dan analitik (FR-09, UC-09).
 *
 * Prinsip:
 *  - Cookie esensial (sesi, CSRF) selalu aktif dan tidak memerlukan persetujuan.
 *  - Iklan (AdSense) dan analitik (GA4) TIDAK dimuat sebelum pengunjung menekan "Terima".
 *  - "Tolak" berarti tidak ada skrip pihak ketiga sama sekali.
 *  - Iklan juga tidak dimuat untuk pengunjung dari EEA, Inggris, dan Swiss (butuh CMP bersertifikat Google);
 *    penentuannya oleh server lewat /ads/eligibility.
 *
 * Fungsi murni di bagian atas diuji lewat `npm run test:js`; bagian DOM di bawah diuji manual.
 */

export const STORAGE_KEY = 'sk_consent';
export const CONSENT_VERSION = 1;
export const CONSENT_TTL_MS = 180 * 24 * 60 * 60 * 1000; // 180 hari

/** Mengurai nilai tersimpan; null bila kosong, rusak, versi lain, atau kedaluwarsa. */
export function parseConsent(raw, now = Date.now()) {
    if (typeof raw !== 'string' || raw === '') {
        return null;
    }

    let data;
    try {
        data = JSON.parse(raw);
    } catch {
        return null;
    }

    if (!data || typeof data !== 'object' || data.v !== CONSENT_VERSION || typeof data.ads !== 'boolean' || typeof data.ts !== 'number') {
        return null;
    }

    if (now - data.ts > CONSENT_TTL_MS || data.ts > now + 60_000) {
        return null;
    }

    return { ads: data.ads, ts: data.ts };
}

export function serializeConsent(ads, now = Date.now()) {
    return JSON.stringify({ v: CONSENT_VERSION, ads: Boolean(ads), ts: now });
}

/** Banner ditampilkan bila belum ada pilihan yang berlaku. */
export function shouldPrompt(state) {
    return state === null;
}

/** Iklan dimuat hanya bila disetujui, ada ID klien, dan negara layak. */
export function shouldLoadAds(state, client, eligible) {
    return Boolean(state && state.ads && client && eligible === true);
}

export function shouldLoadAnalytics(state, ga4Id) {
    return Boolean(state && state.ads && ga4Id && /^G-[A-Z0-9]+$/.test(ga4Id));
}

export function adsenseSrc(client) {
    return `https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=${encodeURIComponent(client)}`;
}

export function ga4Src(id) {
    return `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(id)}`;
}

/** Atribut elemen <ins class="adsbygoogle"> untuk satu unit iklan. */
export function adUnitAttributes(client, slotId) {
    return {
        class: 'adsbygoogle',
        style: 'display:block',
        'data-ad-client': client,
        'data-ad-slot': slotId,
        'data-ad-format': 'auto',
        'data-full-width-responsive': 'true',
    };
}

// ---------------------------------------------------------------------------
// Bagian DOM (hanya berjalan di browser)
// ---------------------------------------------------------------------------

function loadScript(src, attributes = {}) {
    const script = document.createElement('script');
    script.async = true;
    script.src = src;
    Object.entries(attributes).forEach(([key, value]) => script.setAttribute(key, value));
    document.head.appendChild(script);

    return script;
}

async function isEligibleForAds(url) {
    if (!url) {
        return false;
    }
    try {
        const response = await fetch(url, { credentials: 'omit', headers: { Accept: 'application/json' } });
        if (!response.ok) {
            return false;
        }
        const body = await response.json();

        return body.eligible === true;
    } catch {
        return false;
    }
}

function setSlotsHidden(hidden) {
    document.querySelectorAll('[data-ad-container]').forEach((element) => {
        element.hidden = hidden;
    });
}

function fillAdSlots(client) {
    document.querySelectorAll('[data-ad-container]').forEach((container) => {
        const slotId = container.getAttribute('data-ad-slot-id');
        if (!slotId || container.querySelector('ins.adsbygoogle')) {
            return;
        }
        const ins = document.createElement('ins');
        Object.entries(adUnitAttributes(client, slotId)).forEach(([key, value]) => ins.setAttribute(key, value));
        container.appendChild(ins);
        try {
            (window.adsbygoogle = window.adsbygoogle || []).push({});
        } catch {
            // Gagal memasang iklan tidak boleh mengganggu halaman.
        }
    });
}

async function applyConsent(banner, state) {
    const client = banner.dataset.adsenseClient || '';
    const ga4 = banner.dataset.ga4 || '';

    if (shouldLoadAnalytics(state, ga4)) {
        window.dataLayer = window.dataLayer || [];
        window.gtag = function gtag() {
            window.dataLayer.push(arguments);
        };
        window.gtag('js', new Date());
        window.gtag('config', ga4, { anonymize_ip: true });
        loadScript(ga4Src(ga4));
    }

    if (client) {
        const eligible = state && state.ads ? await isEligibleForAds(banner.dataset.eligibilityUrl) : false;
        if (shouldLoadAds(state, client, eligible)) {
            setSlotsHidden(false);
            loadScript(adsenseSrc(client), { crossorigin: 'anonymous' });
            fillAdSlots(client);
        } else {
            setSlotsHidden(true);
        }
    }
}

export function initConsent() {
    const banner = document.getElementById('cookie-banner');
    if (!banner) {
        return;
    }

    const read = () => {
        try {
            return parseConsent(window.localStorage.getItem(STORAGE_KEY));
        } catch {
            return null;
        }
    };

    const show = () => {
        banner.hidden = false;
    };

    let state = read();

    const choose = (ads) => {
        const previous = state;
        try {
            window.localStorage.setItem(STORAGE_KEY, serializeConsent(ads));
        } catch {
            // Penyimpanan diblokir: pilihan berlaku untuk halaman ini saja.
        }
        state = { ads, ts: Date.now() };
        banner.hidden = true;

        // Skrip pihak ketiga yang sudah termuat tidak bisa dicabut; muat ulang halaman.
        if (previous && previous.ads && !ads) {
            window.location.reload();

            return;
        }
        applyConsent(banner, state);
    };

    banner.querySelectorAll('[data-consent]').forEach((button) => {
        button.addEventListener('click', () => choose(button.getAttribute('data-consent') === 'accept'));
    });

    document.querySelectorAll('[data-cookie-settings]').forEach((element) => {
        element.addEventListener('click', show);
    });

    if (shouldPrompt(state)) {
        show();
        setSlotsHidden(true);
    }
    applyConsent(banner, state);
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initConsent);
    } else {
        initConsent();
    }
}
