// Run: node resources/js/tasks.check.mjs
// Links are only made from webUrl (plan 2.7, the editor's link button): it must never let a script URL through.
import assert from 'node:assert/strict';
import { fileKind, filterRule, matchDate, matchOptions, moveKey, ruleActive, webUrl } from './tasks.js';

assert.equal(webUrl('https://laravel.com/docs'), 'https://laravel.com/docs');
assert.equal(webUrl('tiptap.dev/docs'), 'https://tiptap.dev/docs');
for (const bad of ['javascript:alert(1)', 'JAVASCRIPT://x.com/%0aalert(1)', 'java\tscript:alert(1)', 'data:text/html,<b>x</b>', 'ftp://x.com/a', 'hello', '', '   ']) {
    assert.equal(webUrl(bad), '', bad);
}

assert.equal(fileKind({ kind: 'file', name: 'erd-draft.SVG' }), 'image');
assert.equal(fileKind({ kind: 'file', name: 'lab3.pdf' }), 'pdf');
assert.equal(fileKind({ kind: 'file', name: 'notes.docx' }), 'file');
assert.equal(fileKind({ kind: 'link', name: 'x.png' }), 'link');

// Moving a column (plan 3.1): without `after` it lands where the target was, both ways; the heading's half decides otherwise
const cols = ['due', 'plan', 'visibility', 'createdBy'].map((key) => ({ key }));
const keys = (l) => l.map((c) => c.key).join(',');
assert.equal(keys(moveKey(cols, 'due', 'plan')), 'plan,due,visibility,createdBy');
assert.equal(keys(moveKey(cols, 'due', 'createdBy')), 'plan,visibility,createdBy,due');
assert.equal(keys(moveKey(cols, 'createdBy', 'due')), 'createdBy,due,plan,visibility');
assert.equal(keys(moveKey(cols, 'due', 'visibility', false)), 'plan,due,visibility,createdBy');
assert.equal(keys(moveKey(cols, 'createdBy', 'plan', true)), 'due,plan,createdBy,visibility');
assert.equal(moveKey(cols, 'due', 'due'), cols);

// Add filter rows (Đợt 3). Today is Wednesday 2026-11-11, so this week runs Mon 9 to Sun 15.
const T = '2026-11-11';
assert.deepEqual(filterRule(['a']), { op: 'is', v: ['a'] }); // an older saved row: a plain list means "is"
assert.equal(matchDate({ op: 'is', v: ['today'] }, '2026-11-11T09:00', T), true);
assert.equal(matchDate({ op: 'is', v: ['past'] }, '2026-11-10', T), true);
assert.equal(matchDate({ op: 'is', v: ['past'] }, '', T), false);
assert.equal(matchDate({ op: 'is', v: ['week'] }, '2026-11-15', T), true);
assert.equal(matchDate({ op: 'is', v: ['week'] }, '2026-11-16', T), false);
assert.equal(matchDate({ op: 'is', v: ['nextweek'] }, '2026-11-16', T), true);
assert.equal(matchDate({ op: 'is', v: ['lastweek'] }, '2026-11-08', T), true);
assert.equal(matchDate({ op: 'is', v: ['next14'] }, '2026-11-24', T), true);
assert.equal(matchDate({ op: 'is', v: ['next14'] }, '2026-11-25', T), false);
assert.equal(matchDate({ op: 'is', v: ['older'] }, '2026-10-10', T), true);
assert.equal(matchDate({ op: 'is', v: ['month'] }, '2026-10-12', T), true);
assert.equal(matchDate({ op: 'is', v: ['specific'], date: '2026-12-01' }, '2026-12-01', T), true);
assert.equal(matchDate({ op: 'is', v: ['specific'] }, '2026-12-01', T), true); // no date picked yet: keeps everything
assert.equal(matchDate({ op: 'not', v: ['today'] }, '', T), true);
assert.equal(matchDate({ op: 'not', v: ['today'] }, '2026-11-11', T), false);
assert.equal(matchDate({ op: 'empty' }, '', T), true);
assert.equal(matchDate({ op: 'notEmpty' }, '', T), false);
assert.equal(matchDate({ op: 'between', from: '2026-11-01', to: '2026-11-30' }, '2026-11-30', T), true);
assert.equal(matchDate({ op: 'between', from: '2026-11-01' }, '2026-12-30', T), true); // an open end
assert.equal(matchDate({ op: 'between', from: '2026-11-01', to: '2026-11-30' }, '', T), false);
assert.equal(matchDate({ op: 'notBetween', from: '2026-11-01', to: '2026-11-30' }, '2026-12-01', T), true);
assert.equal(ruleActive({ op: 'between' }), false);
assert.equal(ruleActive({ op: 'is', v: ['specific'] }), false);
assert.equal(ruleActive({ op: 'empty' }), true);
assert.equal(matchOptions({ op: 'is', v: [''] }, ''), true); // '' = Unassigned / Only me
assert.equal(matchOptions({ op: 'is', v: ['Huy'] }, 'An'), false);
assert.equal(matchOptions({ op: 'not', v: ['Huy'] }, 'An'), true);
assert.equal(matchOptions({ op: 'is', v: ['o2'] }, ['o1', 'o2']), true); // multi-select
assert.equal(matchOptions({ op: 'empty' }, []), true);
assert.equal(matchOptions({ op: 'notEmpty' }, 'o1'), true);
assert.equal(matchOptions({ op: 'not', v: [] }, 'o1'), true);

console.log('tasks.check: ok');
