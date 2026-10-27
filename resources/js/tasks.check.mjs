// Run: node resources/js/tasks.check.mjs
// Links are only made from webUrl (plan 2.7, the editor's link button): it must never let a script URL through.
import assert from 'node:assert/strict';
import { fileKind, webUrl } from './tasks.js';

assert.equal(webUrl('https://laravel.com/docs'), 'https://laravel.com/docs');
assert.equal(webUrl('tiptap.dev/docs'), 'https://tiptap.dev/docs');
for (const bad of ['javascript:alert(1)', 'JAVASCRIPT://x.com/%0aalert(1)', 'java\tscript:alert(1)', 'data:text/html,<b>x</b>', 'ftp://x.com/a', 'hello', '', '   ']) {
    assert.equal(webUrl(bad), '', bad);
}

assert.equal(fileKind({ kind: 'file', name: 'erd-draft.SVG' }), 'image');
assert.equal(fileKind({ kind: 'file', name: 'lab3.pdf' }), 'pdf');
assert.equal(fileKind({ kind: 'file', name: 'notes.docx' }), 'file');
assert.equal(fileKind({ kind: 'link', name: 'x.png' }), 'link');

console.log('tasks.check: ok');
