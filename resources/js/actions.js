/**
 * Aksi tombol sederhana tanpa atribut onclick inline, agar kompatibel dengan CSP (script-src tanpa 'unsafe-inline').
 * Pemakaian: <button data-action="history-back"> atau <button data-action="reload">.
 */
export const ACTIONS = Object.freeze(['history-back', 'reload']);

/** Mengembalikan nama aksi yang dikenal, atau null untuk nilai lain (mencegah nilai atribut sembarang dieksekusi). */
export function parseAction(value) {
    return typeof value === 'string' && ACTIONS.includes(value) ? value : null;
}

export function runAction(name, win = window) {
    if (name === 'history-back') {
        win.history.back();
    } else if (name === 'reload') {
        win.location.reload();
    }
}

if (typeof document !== 'undefined') {
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-action]') : null;
        const action = target ? parseAction(target.getAttribute('data-action')) : null;
        if (action) {
            event.preventDefault();
            runAction(action);
        }
    });
}
