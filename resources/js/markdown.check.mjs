// Run: node resources/js/markdown.check.mjs
// Đợt 23: Export as Markdown của Page.
import assert from 'node:assert/strict';
import { pageFromMarkdown, toMarkdown } from './markdown.js';
import { looksLikeMarkdown, markdownHtml, pasteAsMarkdown } from './markdown-read.js';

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

// 2026-11-21: Markdown thành HTML (marked) cho dán và tải .md; checklist theo dạng TaskList của Tiptap
assert.equal(
    markdownHtml('- [x] done\n- [ ] todo\n    - [ ] sub'),
    '<ul data-type="taskList"><li data-type="taskItem" data-checked="true">done</li><li data-type="taskItem" data-checked="false">todo<ul data-type="taskList"><li data-type="taskItem" data-checked="false">sub</li></ul></li></ul>',
);
assert.equal(markdownHtml('- a\n- b'), '<ul>\n<li>a</li>\n<li>b</li>\n</ul>\n');
assert.match(markdownHtml('| A | B |\n|---|---|\n| 1 | 2 |'), /<table>[\s\S]*<th>A<\/th>[\s\S]*<td>2<\/td>/);
assert.equal(markdownHtml('```js\nlet a;\n```\n\n![x](/a.png)'), '<pre><code class="language-js">let a;</code></pre>\n<img src="/a.png" alt="x">\n');
assert.deepEqual(pageFromMarkdown('﻿# Notes\r\n\r\nhi', 'x.md'), { title: 'Notes', markdown: '\r\nhi' });
assert.deepEqual(pageFromMarkdown('hi', 'Week 2.md'), { title: 'Week 2', markdown: 'hi' });
assert.equal(pageFromMarkdown('## Sub\nhi', 'a.markdown').title, 'a');
assert.ok(looksLikeMarkdown('## Plan\ntext') && looksLikeMarkdown('use **this**') && looksLikeMarkdown('- one\n- two'));
assert.ok(!looksLikeMarkdown('Just a sentence, 3 * 4 = 12.') && !looksLikeMarkdown('Price #1 item'));
// 2026-11-22: công thức. $x$, \(x\) trong dòng; $$x$$, \[x\] riêng dòng là khối; quy tắc $ của Pandoc giữ "giá $5 và $10" là chữ
const span = (t) => `<span data-type="inline-math" data-latex="${t}"></span>`;
const div = (t) => `<div data-type="block-math" data-latex="${t}"></div>\n`;
assert.equal(markdownHtml('Euler: $e^{i\\pi}+1=0$ done'), `<p>Euler: ${span('e^{i\\pi}+1=0')} done</p>\n`);
assert.equal(markdownHtml('ChatGPT \\(a^2+b^2=c^2\\) here'), `<p>ChatGPT ${span('a^2+b^2=c^2')} here</p>\n`);
assert.equal(markdownHtml('giá $5 và $10 nhé'), '<p>giá $5 và $10 nhé</p>\n');
assert.equal(markdownHtml('$$\n\\int_0^1 x\\,dx\n$$'), div('\\int_0^1 x\\,dx'));
assert.equal(markdownHtml('\\[\n\\frac{a}{b}\n\\]\n\nAfter'), div('\\frac{a}{b}') + '<p>After</p>\n');
assert.equal(markdownHtml('mid $$x+1$$ text'), `<p>mid ${span('x+1')} text</p>\n`);
assert.equal(markdownHtml('`$x$` code'), '<p><code>$x$</code> code</p>\n');
assert.equal(markdownHtml('a $x<y$ "q"'), `<p>a ${span('x&lt;y')} &quot;q&quot;</p>\n`);
assert.equal(markdownHtml('- item $x$'), `<ul>\n<li>item ${span('x')}</li>\n</ul>\n`);
assert.ok(looksLikeMarkdown('Euler $e$ ok') && looksLikeMarkdown('see \\(x\\)') && looksLikeMarkdown('$$\nx\n$$'));
assert.ok(!looksLikeMarkdown('giá $5 và $10'));
const mathDoc = { type: 'doc', content: [p(t('a '), { type: 'inlineMath', attrs: { latex: 'x^2' } }), { type: 'blockMath', attrs: { latex: '\\sum_i i' } }] };
assert.equal(toMarkdown(mathDoc), 'a $x^2$\n\n$$\n\\sum_i i\n$$\n');
assert.equal(markdownHtml(toMarkdown(mathDoc)), `<p>a ${span('x^2')}</p>\n` + div('\\sum_i i'));
// 2026-11-22: dán chữ dáng Markdown: chữ thuần và HTML của VS Code đọc Markdown; HTML dạng tài liệu (web, Word, chính editor) giữ HTML
const md = '## Plan\n- **a**';
assert.ok(pasteAsMarkdown(md) && pasteAsMarkdown(md, '<div style="color:#ccc"><span>## Plan</span></div><div><span>- **a**</span></div>'));
assert.ok(!pasteAsMarkdown(md, '<p>## Plan</p><p>- **a**</p>')); // trang web chỉ có đoạn văn
assert.ok(!pasteAsMarkdown(md, '<p class=MsoNormal><b>Plan</b></p>')); // Word
assert.ok(!pasteAsMarkdown(md, '<div data-pm-slice="1 1 []"><h2>Plan</h2></div>')); // chính editor
assert.ok(!pasteAsMarkdown('Just a sentence.') && !pasteAsMarkdown('giá $5 và $10'));
// Callout 4 kiểu chuẩn GitHub Alert 2 chiều
const calloutDoc = { type: 'doc', content: [{ type: 'callout', attrs: { kind: 'warning' }, content: [p(t('Check dates'))] }] };
assert.equal(toMarkdown(calloutDoc), '> [!WARNING]\n> Check dates\n');
assert.equal(markdownHtml('> [!TIP]\n> Fast shortcut'), '<div data-type="callout" data-callout="tip"><p>Fast shortcut</p>\n</div>\n');
// Căn lề GFM trên bảng
const alignedTbl = {
    type: 'doc',
    content: [{
        type: 'table',
        content: [
            { type: 'tableRow', content: [{ type: 'tableHeader', attrs: { align: 'left' }, content: [p(t('L'))] }, { type: 'tableHeader', attrs: { align: 'center' }, content: [p(t('C'))] }, { type: 'tableHeader', attrs: { align: 'right' }, content: [p(t('R'))] }] },
            { type: 'tableRow', content: [{ type: 'tableCell', content: [p(t('1'))] }, { type: 'tableCell', content: [p(t('2'))] }, { type: 'tableCell', content: [p(t('3'))] }] },
        ],
    }],
};
assert.equal(toMarkdown(alignedTbl), '| L | C | R |\n| :--- | :---: | ---: |\n| 1 | 2 | 3 |\n');
// Bố cục 2 cột 2 chiều qua HTML comment ẩn
const colsDoc = {
    type: 'doc',
    content: [{
        type: 'columns',
        attrs: { cols: 2 },
        content: [
            { type: 'column', content: [p(t('Left'))] },
            { type: 'column', content: [p(t('Right'))] },
        ],
    }],
};
const colsMd = toMarkdown(colsDoc);
assert.equal(colsMd, '<!-- columns -->\n\n<!-- column -->\n\nLeft\n\n<!-- column -->\n\nRight\n\n<!-- /columns -->\n');
assert.match(markdownHtml(colsMd), /<div data-type="columns" data-cols="2"><div data-type="column"><p>Left<\/p><\/div><div data-type="column"><p>Right<\/p><\/div><\/div>/);
console.log('markdown.check.mjs: ok');
