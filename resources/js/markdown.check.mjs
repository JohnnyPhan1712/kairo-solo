// Run: node resources/js/markdown.check.mjs
// Đợt 23: Export as Markdown của Page.
import assert from 'node:assert/strict';
import { toMarkdown } from './markdown.js';

const t = (text, ...marks) => ({ type: 'text', text, ...(marks.length ? { marks } : {}) });
const p = (...c) => ({ type: 'paragraph', content: c });
const li = (...c) => ({ type: 'listItem', content: c });
const doc = {
    type: 'doc',
    content: [
        { type: 'heading', attrs: { level: 2 }, content: [t('Plan')] },
        p(t('Read '), t('this', { type: 'bold' }), t(' at '), t('site', { type: 'link', attrs: { href: 'https://a.test' } }), t(' and '), t('x()', { type: 'code' })),
        { type: 'bulletList', content: [li(p(t('one')), { type: 'bulletList', content: [li(p(t('nested')))] }), li(p(t('two')))] },
        { type: 'orderedList', attrs: { start: 3 }, content: [li(p(t('third')))] },
        { type: 'taskList', content: [{ type: 'taskItem', attrs: { checked: true }, content: [p(t('done'))] }, { type: 'taskItem', attrs: { checked: false }, content: [p(t('todo'))] }] },
        { type: 'image', attrs: { src: '/attachments/5', alt: 'shot.png', width: 200 } },
        { type: 'blockquote', content: [p(t('quote'))] },
        { type: 'codeBlock', attrs: { language: 'js' }, content: [t('let a = 1;')] },
        { type: 'horizontalRule' },
        {
            type: 'table',
            content: [
                { type: 'tableRow', content: [{ type: 'tableHeader', content: [p(t('A'))] }, { type: 'tableHeader', content: [p(t('B|C'))] }] },
                { type: 'tableRow', content: [{ type: 'tableCell', content: [p(t('1'))] }, { type: 'tableCell', content: [p()] }] },
            ],
        },
        p(),
    ],
};

assert.equal(
    toMarkdown(doc, 'Week 1', 'https://kairo.test'),
    [
        '# Week 1',
        '',
        '## Plan',
        '',
        'Read **this** at [site](https://a.test) and `x()`',
        '',
        '- one\n  - nested\n- two',
        '',
        '3. third',
        '',
        '- [x] done\n- [ ] todo',
        '',
        '![shot.png](https://kairo.test/attachments/5)',
        '',
        '> quote',
        '',
        '```js\nlet a = 1;\n```',
        '',
        '---',
        '',
        '| A | B\\|C |\n| --- | --- |\n| 1 |  |',
    ].join('\n') + '\n',
);
assert.equal(toMarkdown({ type: 'doc', content: [p()] }), '\n');
console.log('markdown.check.mjs: ok');
