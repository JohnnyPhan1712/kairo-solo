// Đợt 23, Export as Markdown của Page (như Asana): nội dung Tiptap (JSON) thành Markdown. Gạch chân, tô nổi không có
// trong Markdown nên giữ chữ; ảnh và link trong site thành địa chỉ đầy đủ theo base.
const abs = (url, base) => (/^\//.test(url || '') ? base + url : url || '');

function inline(nodes = [], base) {
    return nodes
        .map((n) => {
            if (n.type === 'hardBreak') return '  \n';
            if (n.type === 'inlineMath') return '$' + n.attrs.latex + '$'; // 2026-11-22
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
        case 'callout': {
            const k = ['note', 'tip', 'warning', 'caution'].includes(n.attrs?.kind) ? n.attrs.kind : 'note';
            const body = blocks(kids, base);
            return `> [!${k.toUpperCase()}]` + (body ? '\n' + body.split('\n').map((l) => (l ? '> ' + l : '>')).join('\n') : '');
        }
        case 'columns': {
            const parts = ['<!-- columns -->'];
            for (const col of kids) {
                parts.push('<!-- column -->');
                const body = blocks(col.content || [], base);
                if (body) parts.push(body);
            }
            parts.push('<!-- /columns -->');
            return parts.join('\n\n');
        }
        case 'codeBlock':
            return '```' + (n.attrs?.language || '') + '\n' + kids.map((t) => t.text).join('') + '\n```';
        case 'horizontalRule':
            return '---';
        case 'blockMath':
            return '$$\n' + (n.attrs?.latex || '') + '\n$$';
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
            const seps = Array.from({ length: cols }, (_, i) => {
                const a = kids.map((r) => r.content?.[i]?.attrs?.align).find((v) => ['left', 'center', 'right'].includes(v));
                return a === 'left' ? ':---' : a === 'center' ? ':---:' : a === 'right' ? '---:' : '---';
            });
            return [rows[0], '| ' + seps.join(' | ') + ' |', ...rows.slice(1)].join('\n');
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

const noBom = (s) => String(s || '').replace(/^\uFEFF/, '');

// Tệp .md thành page: tiêu đề là dòng "# ..." đầu tệp (bỏ khỏi thân), không có thì lấy tên tệp
export function pageFromMarkdown(text, filename = '') {
    const s = noBom(text);
    const m = s.match(/^\s*#[ \t]+(.+?)(?:[ \t]+#+)?[ \t]*(?:\r?\n|$)/);
    return m ? { title: m[1].trim(), markdown: s.slice(m[0].length) } : { title: filename.replace(/\.(md|markdown)$/i, ''), markdown: s };
}
