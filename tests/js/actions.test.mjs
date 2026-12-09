import test from 'node:test';
import assert from 'node:assert/strict';
import { ACTIONS, parseAction, runAction } from '../../resources/js/actions.js';

test('hanya mengenali aksi yang terdaftar', () => {
    assert.equal(parseAction('history-back'), 'history-back');
    assert.equal(parseAction('reload'), 'reload');
    for (const value of ['', 'alert(1)', 'RELOAD', 'reload ', null, undefined, 5, {}, ['reload']]) {
        assert.equal(parseAction(value), null, `harus null untuk: ${String(value)}`);
    }
});

test('daftar aksi tidak dapat diubah', () => {
    assert.ok(Object.isFrozen(ACTIONS));
    assert.deepEqual([...ACTIONS], ['history-back', 'reload']);
});

test('menjalankan aksi yang sesuai pada window yang diberikan', () => {
    const calls = [];
    const fakeWindow = { history: { back: () => calls.push('back') }, location: { reload: () => calls.push('reload') } };

    runAction('history-back', fakeWindow);
    runAction('reload', fakeWindow);
    runAction('tidak-dikenal', fakeWindow);

    assert.deepEqual(calls, ['back', 'reload']);
});

test('mengimpor modul di luar browser tidak melempar galat', async () => {
    assert.equal(typeof document, 'undefined');
    const modul = await import('../../resources/js/actions.js');
    assert.equal(typeof modul.runAction, 'function');
});
