// 2026-11-22: tách khỏi markdown.js để thư viện marked chỉ tải cùng editor (tiptap.js), không vào bundle chính.
import { Marked } from 'marked';

const noBom = (s) => String(s || '').replace(/^\uFEFF/, '');

// ---- 2026-11-21, chiều ngược lại (dán chữ Markdown vào editor, tải tệp .md lên Documents thành page): Markdown thành HTML
// bằng marked (GFM: bảng, checklist, gạch, link tự động, HTML viết thẳng), rồi tiptap.js đọc HTML theo schema của editor
// (thẻ, thuộc tính lạ và link javascript: bị bỏ ở bước đó). Checklist vẽ theo dạng TaskList của Tiptap.
// 2026-11-22, công thức: $x$, \(x\) trong dòng; $$x$$, \[x\] thành khối khi đứng riêng (ChatGPT dùng \( \) và \[ \]).
// Quy tắc $ của Pandoc: sau $ mở và trước $ đóng không có dấu cách, ngay sau $ đóng không là chữ số ("giá $5 và $10" là chữ).
const attr = (v) => v.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
const texHtml = (latex, block) =>
    block ? `<div data-type="block-math" data-latex="${attr(latex.trim())}"></div>\n` : `<span data-type="inline-math" data-latex="${attr(latex.trim())}"></span>`;
const MATH = [
    {
        name: 'blockMath',
        level: 'block',
        start: (src) => src.match(/^ {0,3}(\$\$|\\\[)/m)?.index,
        tokenizer(src) {
            const m = /^ {0,3}(?:\$\$([\s\S]+?)\$\$|\\\[([\s\S]+?)\\\])[ \t]*(?:\n+|$)/.exec(src);
            if (m) return { type: 'blockMath', raw: m[0], text: m[1] ?? m[2] };
        },
        renderer: (t) => texHtml(t.text, true),
    },
    {
        name: 'inlineMath',
        level: 'inline',
        start: (src) => src.match(/\$|\\\(/)?.index,
        tokenizer(src) {
            const m = /^\\\(([\s\S]+?)\\\)/.exec(src) || /^\$\$([^$]+?)\$\$/.exec(src) || /^\$(?![\s$])((?:\\\$|[^$\n])*?[^\s\\])\$(?!\d)/.exec(src);
            if (m) return { type: 'inlineMath', raw: m[0], text: m[1] };
        },
        renderer: (t) => texHtml(t.text, false),
    },
];
const md = new Marked({
    gfm: true,
    extensions: MATH,
    renderer: {
        checkbox: () => '',
        blockquote(token) {
            const body = this.parser.parse(token.tokens);
            const m = /^<p>\[!(NOTE|TIP|WARNING|CAUTION)\](?:[ \t]*(?:<br\s*\/?>|\n)|[ \t]*<\/p>\n?)/i.exec(body);
            if (!m) return `<blockquote>\n${body}</blockquote>\n`;
            const rest = /<\/p>\n?$/.test(m[0]) ? body.slice(m[0].length) : '<p>' + body.slice(m[0].length);
            return `<div data-type="callout" data-callout="${m[1].toLowerCase()}">${rest || '<p></p>'}</div>\n`;
        },
        list(token) {
            if (!token.items.length || !token.items.every((i) => i.task)) return false; // false: marked vẽ như thường
            return '<ul data-type="taskList">' + token.items.map((i) => this.listitem(i)).join('') + '</ul>';
        },
        listitem(item) {
            if (!item.task) return false;
            return `<li data-type="taskItem" data-checked="${!!item.checked}">${this.parser.parse(item.tokens)}</li>`;
        },
    },
});
// Bỏ dòng trống marked thêm cuối khối code; ảnh đứng riêng một dòng là khối ảnh, không bọc trong đoạn (sinh đoạn trống)
// Chuyển cặp chú thích <!-- columns --> / <!-- column --> / <!-- /columns --> về khối 2-3 cột cho Tiptap
export const markdownHtml = (s) =>
    md
        .parse(noBom(s), { async: false })
        .replace(/\n<\/code><\/pre>/g, '</code></pre>')
        .replace(/<p>(<img[^>]*>)<\/p>/g, '$1')
        .replace(/<!--\s*columns\s*-->([\s\S]*?)<!--\s*\/columns\s*-->/g, (_m, inner) => {
            const rawCols = inner.split(/<!--\s*column\s*-->/).map((c) => c.trim()).filter((_, i) => i > 0);
            if (rawCols.length < 2) return inner;
            const cols = rawCols.length > 3 ? [rawCols[0], rawCols[1], rawCols.slice(2).join('\n')] : rawCols;
            return `<div data-type="columns" data-cols="${cols.length}">${cols.map((c) => `<div data-type="column">${c || '<p></p>'}</div>`).join('')}</div>\n`;
        });

// Chữ dán vào có dáng Markdown? (một dấu * lẻ không tính, dễ nhầm với chữ thường)
export const looksLikeMarkdown = (s) =>
    /^ {0,3}(#{1,6}\s+\S|>\s?\S|```|~~~)|^\s*([-*+]|\d+[.)])\s+\S|^\s*\|.*\|\s*$/m.test(s) ||
    /\*\*[^*\n]+\*\*|__[^_\n]+__|~~[^~\n]+~~|`[^`\n]+`|\[[^\]\n]+\]\([^)\s]+\)/.test(s) ||
    /\$\$[\s\S]+?\$\$|\\\([\s\S]+?\\\)|\\\[[\s\S]+?\\\]|(^|[^\w$\\])\$[^\s$](?:[^$\n]*?[^\s$\\])?\$(?!\d)/.test(s); // công thức

// 2026-11-22, như Notion/BlockNote: chữ dán vào đọc thành Markdown khi có dáng Markdown và không kèm HTML dạng tài liệu.
// HTML có thẻ định dạng hay đoạn <p> (trang web, Word, chính editor: data-pm-slice) thì giữ HTML; chữ thuần (Notepad, nút
// Copy của ChatGPT) và HTML của trình soạn code (VS Code chỉ <div>/<span>) thì đọc Markdown.
export const pasteAsMarkdown = (text, html = '') =>
    looksLikeMarkdown(text) && !/data-pm-slice|<(p|h[1-6]|ul|ol|table|strong|b|em|i|a|blockquote|pre|code)[\s>]/i.test(html);
