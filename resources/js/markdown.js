import { Marked } from 'marked';

// Đợt 23, Export as Markdown của Page (như Asana): nội dung Tiptap (JSON) thành Markdown. Gạch chân, tô nổi không có
// trong Markdown nên giữ chữ; ảnh và link trong site thành địa chỉ đầy đủ theo base.
const abs = (url, base) => (/^\//.test(url || '') ? base + url : url || '');

function inline(nodes = [], base) {
    return nodes
        .map((n) => {
            if (n.type === 'hardBreak') return '  \n';
            if (n.type !== 'text') return '';
            let s = n.text;
            const has = (m) => (n.marks || []).find((x) => x.type === m);
            if (has('code')) return '`' + s + '`';
            if (has('bold')) s = `**${s}**`;
            if (has('italic')) s = `_${s}_`;
            if (has('strike')) s = `~~${s}~~`;
            if (has('link')) s = `[${s}](${abs(has('link').attrs.href, base)})`;
            return s;
        })
        .join('');
}

const indent = (text, pad) => text.split('\n').map((l, i) => (i && l ? pad + l : l)).join('\n');

function block(n, base) {
    const kids = n.content || [];
    switch (n.type) {
        case 'paragraph':
            return inline(kids, base);
        case 'heading':
            return '#'.repeat(n.attrs?.level || 1) + ' ' + inline(kids, base);
        case 'blockquote':
            return blocks(kids, base).split('\n').map((l) => '> ' + l).join('\n');
        case 'codeBlock':
            return '```' + (n.attrs?.language || '') + '\n' + kids.map((t) => t.text).join('') + '\n```';
        case 'horizontalRule':
            return '---';
        case 'image':
            return `![${n.attrs?.alt || ''}](${abs(n.attrs?.src, base)})`;
        case 'bulletList':
        case 'orderedList':
        case 'taskList':
            return kids
                .map((item, i) => {
                    const mark = n.type === 'orderedList' ? `${(n.attrs?.start || 1) + i}. ` : n.type === 'taskList' ? `- [${item.attrs?.checked ? 'x' : ' '}] ` : '- ';
                    return mark + indent(blocks(item.content, base, '\n'), ' '.repeat(n.type === 'taskList' ? 2 : mark.length));
                })
                .join('\n');
        case 'table': {
            const rows = kids.map((r) => '| ' + (r.content || []).map((c) => blocks(c.content, base, ' ').replace(/\|/g, '\\|')).join(' | ') + ' |');
            const cols = (kids[0]?.content || []).length;
            return [rows[0], '|' + ' --- |'.repeat(cols), ...rows.slice(1)].join('\n');
        }
        default:
            return blocks(kids, base);
    }
}

function blocks(nodes = [], base, sep = '\n\n') {
    return nodes
        .map((n) => block(n, base))
        .filter((s) => s !== '')
        .join(sep);
}

export function toMarkdown(doc, title = '', base = '') {
    const body = blocks((doc && doc.content) || [], base);
    return (title ? `# ${title}\n\n` : '') + body + '\n';
}

// ---- 2026-11-21, chiều ngược lại (dán chữ Markdown vào editor, tải tệp .md lên Documents thành page): Markdown thành HTML
// bằng marked (GFM: bảng, checklist, gạch, link tự động, HTML viết thẳng), rồi tiptap.js đọc HTML theo schema của editor
// (thẻ, thuộc tính lạ và link javascript: bị bỏ ở bước đó). Checklist vẽ theo dạng TaskList của Tiptap.
const md = new Marked({
    gfm: true,
    renderer: {
        checkbox: () => '',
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
const noBom = (s) => String(s || '').replace(/^﻿/, '');
// Bỏ dòng trống marked thêm cuối khối code; ảnh đứng riêng một dòng là khối ảnh, không bọc trong đoạn (sinh đoạn trống)
export const markdownHtml = (s) =>
    md
        .parse(noBom(s), { async: false })
        .replace(/\n<\/code><\/pre>/g, '</code></pre>')
        .replace(/<p>(<img[^>]*>)<\/p>/g, '$1');

// Tệp .md thành page: tiêu đề là dòng "# ..." đầu tệp (bỏ khỏi thân), không có thì lấy tên tệp
export function pageFromMarkdown(text, filename = '') {
    const s = noBom(text);
    const m = s.match(/^\s*#[ \t]+(.+?)(?:[ \t]+#+)?[ \t]*(?:\r?\n|$)/);
    return m ? { title: m[1].trim(), markdown: s.slice(m[0].length) } : { title: filename.replace(/\.(md|markdown)$/i, ''), markdown: s };
}

// Chữ dán vào có dáng Markdown? (một dấu * lẻ không tính, dễ nhầm với chữ thường)
export const looksLikeMarkdown = (s) =>
    /^ {0,3}(#{1,6}\s+\S|>\s?\S|```|~~~)|^\s*([-*+]|\d+[.)])\s+\S|^\s*\|.*\|\s*$/m.test(s) ||
    /\*\*[^*\n]+\*\*|__[^_\n]+__|~~[^~\n]+~~|`[^`\n]+`|\[[^\]\n]+\]\([^)\s]+\)/.test(s);
