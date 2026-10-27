// Run: node resources/js/common/utils.check.mjs
// The real app's copies of the mockup helpers: links must never let a script URL through, and the plan rule must hold.
import assert from 'node:assert/strict';
import { fileKind, fmtDue, planOf, webUrl } from './utils.js';

assert.equal(webUrl('https://laravel.com/docs'), 'https://laravel.com/docs');
assert.equal(webUrl('tiptap.dev/docs'), 'https://tiptap.dev/docs');
for (const bad of ['javascript:alert(1)', 'JAVASCRIPT://x.com/%0aalert(1)', 'java\tscript:alert(1)', 'data:text/html,<b>x</b>', 'ftp://x.com/a', 'hello', '', '   ']) {
    assert.equal(webUrl(bad), '', bad);
}

assert.equal(fileKind({ kind: 'file', name: 'erd-draft.SVG' }), 'image');
assert.equal(fileKind({ kind: 'link', name: 'x.png' }), 'link');

const now = new Date('2026-10-21T10:00');
assert.equal(fmtDue('2026-10-24T17:00', now), 'Oct 24, 17:00');
assert.equal(fmtDue('2027-01-02', now), 'Jan 2 2027');

const b = (s, e) => ({ start: new Date(`2026-10-21T${s}`), end: new Date(`2026-10-21T${e}`) });
assert.deepEqual(planOf([b('08:00', '09:00'), b('11:00', '12:00')], now).missed, null); // a later session is still ahead
assert.equal(planOf([b('08:00', '09:00'), b('09:00', '09:30')], now).missed.end.getHours(), 9); // the last ended block is the miss

console.log('utils.check: ok');
