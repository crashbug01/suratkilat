import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';

/**
 * Menjaga kontras warna tema (WCAG 2.1 AA, PRD 9) langsung dari resources/css/app.css.
 * Teks dengan opasitas (mis. text-base-content/70) diperkirakan dengan pencampuran sRGB terhadap latar.
 * Ini pendekatan konservatif; Lighthouse dan axe di browser tetap menjadi pemeriksa akhir.
 */
const css = readFileSync(join(dirname(fileURLToPath(import.meta.url)), '../../resources/css/app.css'), 'utf8');

const theme = {};
for (const match of css.matchAll(/--color-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})/g)) {
    theme[match[1]] = match[2];
}

const rgb = (hex) => [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16));
const channel = (c) => {
    const v = c / 255;
    return v <= 0.03928 ? v / 12.92 : ((v + 0.055) / 1.055) ** 2.4;
};
const luminance = ([r, g, b]) => 0.2126 * channel(r) + 0.7152 * channel(g) + 0.0722 * channel(b);
const blend = (fg, bg, alpha) => fg.map((c, i) => Math.round(c * alpha + bg[i] * (1 - alpha)));

export function contrast(foreground, background, alpha = 1) {
    const bg = rgb(theme[background]);
    const fg = blend(rgb(theme[foreground]), bg, alpha);
    const [lighter, darker] = [luminance(fg), luminance(bg)].sort((a, b) => b - a);

    return (lighter + 0.05) / (darker + 0.05);
}

// Pasangan yang benar-benar dipakai di tampilan (teks biasa membutuhkan 4,5:1).
const PAIRS = [
    ['base-content', 'base-100', 1],
    ['base-content', 'base-200', 1],
    ['base-content', 'base-100', 0.8],
    ['base-content', 'base-200', 0.8],
    ['base-content', 'base-100', 0.7],
    ['base-content', 'base-200', 0.7],
    ['primary', 'base-100', 1],
    ['primary', 'base-200', 1],
    ['primary-content', 'primary', 1],
    ['secondary', 'base-100', 1],
    ['secondary', 'base-200', 1],
    ['accent-content', 'accent', 1],
    ['error', 'base-100', 1],
    ['error', 'base-200', 1],
    ['error-content', 'error', 1],
    ['neutral-content', 'neutral', 1],
];

test('tema memuat seluruh token warna yang dibutuhkan', () => {
    for (const [fg, bg] of PAIRS) {
        assert.ok(theme[fg], `token ${fg} tidak ditemukan di app.css`);
        assert.ok(theme[bg], `token ${bg} tidak ditemukan di app.css`);
    }
});

for (const [fg, bg, alpha] of PAIRS) {
    test(`kontras ${fg}${alpha < 1 ? `/${alpha * 100}` : ''} terhadap ${bg} minimal 4,5:1`, () => {
        const ratio = contrast(fg, bg, alpha);
        assert.ok(ratio >= 4.5, `rasio ${ratio.toFixed(2)} di bawah 4,5`);
    });
}

test('opasitas teks sekunder di tampilan tidak lebih rendah dari 70%', () => {
    const root = join(dirname(fileURLToPath(import.meta.url)), '../../resources/views');
    const offenders = [];

    const walk = (dir) => {
        for (const entry of readdirSync(dir, { withFileTypes: true })) {
            const path = join(dir, entry.name);
            if (entry.isDirectory()) {
                walk(path);
            } else if (entry.name.endsWith('.blade.php')) {
                for (const match of readFileSync(path, 'utf8').matchAll(/text-base-content\/(\d+)/g)) {
                    if (Number(match[1]) < 70) {
                        offenders.push(`${path}: ${match[0]}`);
                    }
                }
            }
        }
    };

    walk(root);

    assert.deepEqual(offenders, []);
});
