<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\CommonMark\Node\Block\BlockQuote;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\Heading;
use League\CommonMark\Extension\CommonMark\Node\Block\HtmlBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\IndentedCode;
use League\CommonMark\Extension\CommonMark\Node\Block\ListBlock;
use League\CommonMark\Extension\CommonMark\Node\Block\ThematicBreak;
use League\CommonMark\Extension\CommonMark\Node\Inline\Code;
use League\CommonMark\Extension\CommonMark\Node\Inline\Emphasis;
use League\CommonMark\Extension\CommonMark\Node\Inline\HtmlInline;
use League\CommonMark\Extension\CommonMark\Node\Inline\Image;
use League\CommonMark\Extension\CommonMark\Node\Inline\Link;
use League\CommonMark\Extension\CommonMark\Node\Inline\Strong;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\Strikethrough\Strikethrough;
use League\CommonMark\Extension\Table\Table;
use League\CommonMark\Extension\Table\TableCell;
use League\CommonMark\Extension\TaskList\TaskListItemMarker;
use League\CommonMark\Node\Block\Paragraph;
use League\CommonMark\Node\Inline\Newline;
use League\CommonMark\Node\Inline\Text;
use League\CommonMark\Node\Node;
use League\CommonMark\Parser\MarkdownParser;

/**
 * MCP 2b (2026-11-26): nội dung page (JSON Tiptap của editor, resources/js/tiptap.js) ↔ Markdown cho agent đọc và viết.
 * Đọc Markdown bằng league/commonmark (GFM: bảng, checklist, gạch), công thức $x$ / $$x$$ như markdown-read.js.
 * Mất khi ra Markdown: bình luận gắn chữ, cỡ ảnh, ô gộp, căn lề bảng, tô màu (highlight).
 */
class PageMarkdown
{
    const MATH_BLOCK = '/^( {0,3})(?:\$\$([\s\S]+?)\$\$|\\\\\[([\s\S]+?)\\\\\])[ \t]*$/m';

    const MATH_INLINE = '/\\\\\((.+?)\\\\\)|\$\$([^$\n]+?)\$\$|(?<![\w$\\\\])\$(?![\s$])((?:\\\\\$|[^$\n])*?[^\s\\\\])\$(?!\d)/';

    const HOLD = '/\x{E000}(\d+)\x{E001}/u';

    /** Khối code ``` / ~~~ và code trong dòng: công thức không được bắt vào trong chúng. */
    const CODE = '/^ {0,3}(`{3,}|~{3,})[^\n]*\n[\s\S]*?^ {0,3}\1[ \t]*$|(`+)(?!`)[\s\S]*?(?<!`)\2(?!`)/m';

    /** Rà soát bảo mật 2b: trích dẫn lồng sâu làm đơ editor của mọi người xem page. */
    const MAX_NESTING = 10;

    /** Công thức tách ra trước khi đọc Markdown (để * _ trong LaTeX không thành chữ đậm): [latex, mã gốc]. */
    private array $math = [];

    // ---------- Markdown → JSON ----------

    public static function fromMarkdown(string $markdown): array
    {
        return (new self)->parse($markdown);
    }

    private function parse(string $markdown): array
    {
        $hold = function (string $latex, string $raw): string {
            $this->math[] = [trim($latex), $raw];

            return "\u{E000}".(count($this->math) - 1)."\u{E001}";
        };
        $markdown = str_replace(["\u{E000}", "\u{E001}", "\u{E002}", "\u{E003}"], '', $markdown); // ký tự giữ chỗ dành riêng
        $code = [];
        $markdown = self::replace(self::CODE, function ($m) use (&$code) {
            $code[] = $m[0];

            return "\u{E002}".(count($code) - 1)."\u{E003}";
        }, $markdown);
        $markdown = self::replace(self::MATH_BLOCK, fn ($m) => $m[1].$hold(($m[2] ?? '') !== '' ? $m[2] : $m[3], substr($m[0], strlen($m[1]))), $markdown);
        $markdown = self::replace(self::MATH_INLINE, fn ($m) => $hold(array_values(array_filter(array_slice($m, 1), fn ($g) => $g !== ''))[0] ?? '', $m[0]), $markdown);
        $markdown = self::replace('/\x{E002}(\d+)\x{E003}/u', fn ($m) => $code[$m[1]], $markdown);

        $env = new Environment(['max_nesting_level' => self::MAX_NESTING]);
        $env->addExtension(new CommonMarkCoreExtension);
        $env->addExtension(new GithubFlavoredMarkdownExtension);
        $blocks = $this->blocks((new MarkdownParser($env))->parse($markdown), true);

        return ['type' => 'doc', 'content' => $blocks ?: [['type' => 'paragraph']]];
    }

    /** preg_replace_callback báo lỗi (quá nhiều quay lui với chữ rất dài) thành lỗi nhập liệu, không thành lỗi 500. */
    private static function replace(string $pattern, callable $fn, string $text): string
    {
        return preg_replace_callback($pattern, $fn, $text)
            ?? throw ValidationException::withMessages(['markdown' => 'This Markdown is too long or complex to read. Split it into smaller parts.']);
    }

    /** Khối con của $parent; ảnh trong đoạn văn tách thành khối riêng (ảnh của editor là khối). */
    private function blocks(Node $parent, bool $allowColumns = false): array
    {
        $nodes = iterator_to_array($parent->children(), false);
        $out = [];
        $count = count($nodes);
        for ($i = 0; $i < $count; $i++) {
            $node = $nodes[$i];
            if ($allowColumns && $node instanceof HtmlBlock && preg_match('/^<!--\s*columns\s*-->$/', trim($node->getLiteral()))) {
                $cols = [];
                $cur = null;
                $closed = false;
                for ($j = $i + 1; $j < $count; $j++) {
                    $sub = $nodes[$j];
                    if ($sub instanceof HtmlBlock) {
                        $lit = trim($sub->getLiteral());
                        if (preg_match('/^<!--\s*\/columns\s*-->$/', $lit)) {
                            if ($cur !== null) {
                                $cols[] = $cur;
                            }
                            $closed = true;
                            $i = $j;
                            break;
                        }
                        if (preg_match('/^<!--\s*column\s*-->$/', $lit)) {
                            if ($cur !== null) {
                                $cols[] = $cur;
                            }
                            $cur = [];

                            continue;
                        }
                    }
                    if ($cur === null) {
                        $cur = [];
                    }
                    foreach ($this->block($sub) as $b) {
                        if (($b['type'] ?? '') !== 'table' && ($b['type'] ?? '') !== 'columns') {
                            $cur[] = $b;
                        }
                    }
                }
                if ($closed && count($cols) >= 2) {
                    if (count($cols) > 3) {
                        $rest = array_merge(...array_slice($cols, 2));
                        $cols = [$cols[0], $cols[1], $rest];
                    }
                    $colNodes = array_map(fn ($items) => $this->node('column', null, $items ?: [['type' => 'paragraph']]), $cols);
                    $out[] = $this->node('columns', ['cols' => count($colNodes)], $colNodes);

                    continue;
                }
                if (! $closed) {
                    // Thiếu thẻ đóng: không làm mất chữ, giữ các khối phẳng
                    if ($cur !== null) {
                        $cols[] = $cur;
                    }
                    foreach ($cols as $colItems) {
                        array_push($out, ...$colItems);
                    }
                    break;
                }
                foreach ($cols as $colItems) {
                    array_push($out, ...$colItems);
                }

                continue;
            }
            array_push($out, ...$this->block($node));
        }

        return $out;
    }

    private function block(Node $node): array
    {
        return match (true) {
            $node instanceof Paragraph => $this->paragraph($node),
            $node instanceof Heading => [$this->node('heading', ['level' => min($node->getLevel(), 6)], $this->inline($node))],
            $node instanceof BlockQuote => [$this->blockquote($node)],
            $node instanceof ListBlock => [$this->list($node)],
            $node instanceof FencedCode, $node instanceof IndentedCode => [$this->node('codeBlock',
                ['language' => $node instanceof FencedCode ? (($node->getInfoWords()[0] ?? '') ?: null) : null],
                $this->texts(rtrim($this->restore($node->getLiteral()), "\n")))],
            $node instanceof ThematicBreak => [['type' => 'horizontalRule']],
            $node instanceof Table => [$this->table($node)],
            $node instanceof HtmlBlock => [$this->node('paragraph', null, $this->texts($this->restore(trim($node->getLiteral()))))], // HTML viết thẳng giữ là chữ
            default => $this->blocks($node),
        };
    }

    /** Trích dẫn thường hoặc GitHub Alert (> [!NOTE|TIP|WARNING|CAUTION]) thành khối Callout. */
    private function blockquote(BlockQuote $node): array
    {
        $children = iterator_to_array($node->children(), false);
        $first = $children[0] ?? null;
        $lead = $first instanceof Paragraph ? $first->firstChild() : null;
        if ($first instanceof Paragraph && $lead instanceof Text) {
            $head = $lead->getLiteral();
            if (preg_match('/^\[!(NOTE|TIP|WARNING|CAUTION)\](?:[ \t]*$)/i', trim($head), $m)) {
                $kind = strtolower($m[1]);
                $next = $lead->next();
                $lead->detach();
                if ($next instanceof Newline) {
                    $next->detach();
                }
                $blocks = [];
                if ($first->hasChildren()) {
                    array_push($blocks, ...$this->paragraph($first));
                }
                foreach (array_slice($children, 1) as $c) {
                    array_push($blocks, ...$this->block($c));
                }

                return $this->node('callout', ['kind' => $kind], $blocks ?: [['type' => 'paragraph']]);
            }
        }

        return $this->node('blockquote', null, $this->blocks($node) ?: [['type' => 'paragraph']]);
    }

    private function paragraph(Paragraph $node): array
    {
        // Đoạn chỉ có một công thức $$x$$ hoặc \[x\] là khối công thức
        if (preg_match('/^\x{E000}(\d+)\x{E001}$/u', trim($this->plain($node)), $m)
            && (str_starts_with($this->math[$m[1]][1], '$$') || str_starts_with($this->math[$m[1]][1], '\\['))) {
            return [$this->node('blockMath', ['latex' => $this->math[$m[1]][0]])];
        }
        $images = [];
        $inline = $this->inline($node, [], $images);

        return [...($inline ? [$this->node('paragraph', null, $inline)] : []), ...$images];
    }

    private function list(ListBlock $node): array
    {
        $items = iterator_to_array($node->children(), false);
        $tasks = (bool) array_filter($items, fn (Node $i) => $this->marker($i) !== null);
        $content = array_map(function ($item) use ($tasks) {
            $blocks = $this->blocks($item);
            if (($blocks[0]['type'] ?? '') !== 'paragraph') { // schema của editor: mục danh sách bắt đầu bằng đoạn văn
                array_unshift($blocks, ['type' => 'paragraph']);
            }
            if ($tasks && isset($blocks[0]['content'][0]['text'])) { // chữ sau "[ ]" bắt đầu bằng dấu cách
                $blocks[0]['content'][0]['text'] = ltrim($blocks[0]['content'][0]['text']);
                if ($blocks[0]['content'][0]['text'] === '') {
                    array_shift($blocks[0]['content']);
                }
                if (! $blocks[0]['content']) {
                    unset($blocks[0]['content']);
                }
            }

            return $this->node($tasks ? 'taskItem' : 'listItem', $tasks ? ['checked' => (bool) $this->marker($item)?->isChecked()] : null, $blocks);
        }, $items);
        $ordered = $node->getListData()->type === ListBlock::TYPE_ORDERED;

        return $this->node($tasks ? 'taskList' : ($ordered ? 'orderedList' : 'bulletList'),
            $ordered && ! $tasks ? ['start' => $node->getListData()->start ?? 1] : null, $content);
    }

    private function marker(Node $item): ?TaskListItemMarker
    {
        $first = $item->firstChild()?->firstChild();

        return $first instanceof TaskListItemMarker ? $first : null;
    }

    private function table(Table $node): array
    {
        $rows = [];
        foreach ($node->children() as $section) {
            foreach ($section->children() as $row) {
                $rows[] = $this->node('tableRow', null, array_map(function (Node $cell) {
                    $align = $cell instanceof TableCell ? $cell->getAlign() : null;
                    $attrs = in_array($align, ['left', 'center', 'right'], true) ? ['align' => $align] : null;

                    return $this->node(
                        $cell instanceof TableCell && $cell->getType() === TableCell::TYPE_HEADER ? 'tableHeader' : 'tableCell',
                        $attrs,
                        [$this->node('paragraph', null, $this->inline($cell))]
                    );
                }, iterator_to_array($row->children(), false)));
            }
        }

        return $this->node('table', null, $rows);
    }

    /** Chữ trong dòng kèm mark; $images nhận ảnh gặp trong đoạn. */
    private function inline(Node $parent, array $marks = [], ?array &$images = null): array
    {
        $out = [];
        foreach ($parent->children() as $node) {
            $nested = function (array $mark) use ($node, $marks, &$images) { // tham chiếu: ảnh trong link vẫn về đoạn
                return $this->inline($node, [...$marks, $mark], $images);
            };
            array_push($out, ...match (true) {
                $node instanceof Text => $this->texts($node->getLiteral(), $marks, true),
                $node instanceof Code => $this->texts($this->restore($node->getLiteral()), [['type' => 'code']]), // mark code của editor loại mọi mark khác
                $node instanceof Strong => $nested(['type' => 'bold']),
                $node instanceof Emphasis => $nested(['type' => 'italic']),
                $node instanceof Strikethrough => $nested(['type' => 'strike']),
                $node instanceof Link => self::safeUrl($node->getUrl(), true)
                    ? $nested(['type' => 'link', 'attrs' => self::linkAttrs($node->getUrl())])
                    : $this->inline($node, $marks, $images),
                $node instanceof Image => $this->image($node, $images),
                $node instanceof Newline => $node->getType() === Newline::HARDBREAK ? [['type' => 'hardBreak']] : $this->texts(' ', $marks),
                $node instanceof HtmlInline => $this->texts($this->restore($node->getLiteral()), $marks),
                $node instanceof TaskListItemMarker => [],
                default => $this->inline($node, $marks, $images),
            });
        }

        return $this->merge($out);
    }

    /**
     * Ảnh: chỉ tệp của Kairo (/attachments/id). Ảnh ngoài thành link phải bấm (rà soát bảo mật 2b: ảnh ngoài tự tải khi mở
     * page, agent bị lừa có thể giấu dữ liệu trong địa chỉ ảnh); địa chỉ lạ (javascript:, data:) chỉ còn chữ.
     */
    private function image(Image $node, ?array &$images): array
    {
        $alt = $this->restore($this->plain($node));
        if (! self::safeUrl($node->getUrl(), false)) {
            return self::safeUrl($node->getUrl(), true)
                ? $this->texts($alt ?: $node->getUrl(), [['type' => 'link', 'attrs' => self::linkAttrs($node->getUrl())]])
                : $this->texts($alt);
        }
        $image = $this->node('image', ['src' => $node->getUrl(), 'alt' => $alt ?: null, 'title' => $node->getTitle() ?: null]);
        if ($images === null) { // ô bảng, tiêu đề: ảnh không đứng được ở đó, giữ chữ
            return $this->texts($alt);
        }
        $images[] = $image;

        return [];
    }

    /** Chữ thành các node text; $math: thay chỗ giữ công thức bằng inlineMath. */
    private function texts(string $text, array $marks = [], bool $math = false): array
    {
        if ($text === '') {
            return [];
        }
        if (! $math) {
            return [['type' => 'text', 'text' => $text] + ($marks ? ['marks' => $marks] : [])];
        }
        $out = [];
        foreach (preg_split(self::HOLD, $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) {
            if ($i % 2) {
                $out[] = $this->node('inlineMath', ['latex' => $this->math[$part][0] ?? '']);
            } else {
                array_push($out, ...$this->texts($part, $marks));
            }
        }

        return $out;
    }

    /** Gộp text liền nhau cùng mark (Tiptap cũng gộp). */
    private function merge(array $nodes): array
    {
        $out = [];
        foreach ($nodes as $n) {
            $last = end($out);
            if ($last && $n['type'] === 'text' && $last['type'] === 'text' && ($last['marks'] ?? []) === ($n['marks'] ?? [])) {
                $out[array_key_last($out)]['text'] .= $n['text'];
            } else {
                $out[] = $n;
            }
        }

        return $out;
    }

    private function plain(Node $node): string
    {
        $text = '';
        foreach ($node->iterator() as $n) {
            if ($n instanceof Text || $n instanceof Code) {
                $text .= $n->getLiteral();
            }
        }

        return $text;
    }

    /** Mã gốc của công thức trong khối code, HTML (không phải công thức). */
    private function restore(string $text): string
    {
        return preg_replace_callback(self::HOLD, fn ($m) => $this->math[$m[1]][1] ?? '', $text) ?? $text;
    }

    private function node(string $type, ?array $attrs = null, ?array $content = null): array
    {
        return ['type' => $type] + ($attrs !== null ? ['attrs' => $attrs] : []) + ($content ? ['content' => $content] : []);
    }

    /** Link: http(s), mailto; ảnh: chỉ tệp của Kairo (/attachments/id). Không javascript:, data:. */
    public static function safeUrl(string $url, bool $link): bool
    {
        return (bool) preg_match($link ? '#^(https?://|mailto:)#i' : '#^/attachments/\d+$#', trim($url));
    }

    private static function linkAttrs(string $href): array
    {
        return ['href' => $href, 'target' => '_blank', 'rel' => 'noopener noreferrer nofollow', 'class' => null];
    }

    // ---------- JSON → Markdown ----------

    public static function toMarkdown(?array $doc): string
    {
        return rtrim(self::blocksMd($doc['content'] ?? []))."\n";
    }

    private static function blocksMd(array $nodes, string $gap = "\n\n"): string
    {
        return implode('', array_map(fn ($n) => self::blockMd($n).$gap, $nodes));
    }

    private static function blockMd(array $n): string
    {
        $content = $n['content'] ?? [];
        $attrs = $n['attrs'] ?? [];

        return match ($n['type'] ?? '') {
            'paragraph' => self::lineStart(self::inlineMd($content)),
            'heading' => str_repeat('#', (int) ($attrs['level'] ?? 1)).' '.self::inlineMd($content),
            'blockquote' => self::indent(rtrim(self::blocksMd($content)), '> ', '> '),
            'callout' => self::calloutMd($attrs, $content),
            'columns' => self::columnsMd($content),
            'bulletList' => self::listMd($content, fn () => '- '),
            'orderedList' => self::listMd($content, fn ($i) => ((int) ($attrs['start'] ?? 1) + $i).'. '),
            'taskList' => self::listMd($content, fn ($i, $item) => '- ['.(($item['attrs']['checked'] ?? false) ? 'x' : ' ').'] '),
            'codeBlock' => ($fence = self::fence($text = self::plainOf($content), 3)).($attrs['language'] ?? '')."\n".$text."\n".$fence,
            'horizontalRule' => '---',
            'image' => '!['.self::escape((string) ($attrs['alt'] ?? '')).']('.($attrs['src'] ?? '').')',
            'blockMath' => '$$'.($attrs['latex'] ?? '').'$$',
            'table' => self::tableMd($content),
            default => rtrim(self::blocksMd($content)) ?: self::inlineMd($content),
        };
    }

    private static function calloutMd(array $attrs, array $content): string
    {
        $kind = strtolower((string) ($attrs['kind'] ?? 'note'));
        $tag = '[!'.strtoupper(in_array($kind, ['note', 'tip', 'warning', 'caution'], true) ? $kind : 'note').']';
        $body = rtrim(self::blocksMd($content));

        return $body === '' ? '> '.$tag : '> '.$tag."\n".self::indent($body, '> ', '> ');
    }

    private static function columnsMd(array $cols): string
    {
        $parts = ['<!-- columns -->'];
        foreach ($cols as $col) {
            $parts[] = '<!-- column -->';
            $body = rtrim(self::blocksMd($col['content'] ?? []));
            if ($body !== '') {
                $parts[] = $body;
            }
        }
        $parts[] = '<!-- /columns -->';

        return implode("\n\n", $parts);
    }

    private static function listMd(array $items, callable $bullet): string
    {
        $lines = [];
        foreach ($items as $i => $item) {
            $mark = $bullet($i, $item);
            // dòng sau thụt theo dấu danh sách ("- ", "12. "), không tính "[ ] " của checklist
            $lines[] = self::indent(rtrim(self::blocksMd($item['content'] ?? [])), $mark, str_repeat(' ', strlen(preg_replace('/\[.\] $/', '', $mark))));
        }

        return implode("\n", $lines);
    }

    private static function tableMd(array $rows): string
    {
        $cells = array_map(fn ($row) => array_map(fn ($c) => str_replace(["\\\n", "\n", '|'], [' ', ' ', '\|'], trim( // GFM: | trong ô (cả trong code) phải thoát
            self::blocksMd($c['content'] ?? [], ' '))), $row['content'] ?? []), $rows);
        $width = max(array_map('count', $cells) ?: [1]);
        $seps = [];
        for ($i = 0; $i < $width; $i++) {
            $align = null;
            foreach ($rows as $r) {
                $a = $r['content'][$i]['attrs']['align'] ?? null;
                if (in_array($a, ['left', 'center', 'right'], true)) {
                    $align = $a;
                    break;
                }
            }
            $seps[] = match ($align) {
                'left' => ':---',
                'center' => ':---:',
                'right' => '---:',
                default => '---',
            };
        }
        $line = fn ($row) => '| '.implode(' | ', array_pad($row, $width, '')).' |';
        $head = array_shift($cells) ?? [];

        return implode("\n", [$line($head), '| '.implode(' | ', $seps).' |', ...array_map($line, $cells)]);
    }

    /** Mở, đóng mark theo chồng (như prosemirror-markdown) để mark lồng nhau không vỡ. */
    private static function inlineMd(array $nodes): string
    {
        $out = '';
        $open = [];
        $close = function (int $keep) use (&$open, &$out) {
            while (count($open) > $keep) {
                $out .= self::markMd((array) array_pop($open), false);
            }
        };
        foreach ($nodes as $n) {
            $marks = array_values(array_filter($n['marks'] ?? [], fn ($m) => in_array($m['type'], ['bold', 'italic', 'strike', 'link'], true)));
            $keep = 0;
            while ($keep < count($open) && $keep < count($marks) && $open[$keep] == $marks[$keep]) {
                $keep++;
            }
            $close($keep);
            foreach (array_slice($marks, $keep) as $m) {
                $open[] = $m;
                $out .= self::markMd($m, true);
            }
            $code = collect($n['marks'] ?? [])->contains('type', 'code');
            $out .= match ($n['type'] ?? '') {
                'text' => $code ? self::codeSpan($n['text'] ?? '') : self::escape($n['text'] ?? ''),
                'hardBreak' => "\\\n",
                'inlineMath' => '$'.($n['attrs']['latex'] ?? '').'$',
                'mention' => '@'.($n['attrs']['label'] ?? ''),
                'image' => self::blockMd($n),
                default => self::escape(self::plainOf($n['content'] ?? [])),
            };
        }
        $close(0);

        return $out;
    }

    private static function markMd(array $mark, bool $opening): string
    {
        return match ($mark['type']) {
            'bold' => '**',
            'italic' => '*',
            'strike' => '~~',
            'link' => $opening ? '[' : ']('.(preg_match('/[\s()<>]/', $href = $mark['attrs']['href'] ?? '') ? '<'.str_replace(['<', '>'], ['%3C', '%3E'], $href).'>' : $href).')',
            default => '', // lời gọi đã lọc còn 4 loại trên
        };
    }

    /** Chuỗi ` dài hơn chuỗi ` dài nhất trong $text, ít nhất $min. */
    private static function fence(string $text, int $min): string
    {
        preg_match_all('/`+/', $text, $m);

        return str_repeat('`', max($min, max(array_map('strlen', $m[0]) ?: [0]) + 1));
    }

    private static function codeSpan(string $text): string
    {
        $fence = self::fence($text, 1);
        $pad = str_starts_with($text, '`') || str_ends_with($text, '`') ? ' ' : ''; // CommonMark bỏ một dấu cách hai đầu

        return $fence.$pad.$text.$pad.$fence;
    }

    private static function escape(string $text): string
    {
        return preg_replace('/([\\\\`*_\[\]<>~$])/', '\\\\$1', $text);
    }

    /** Đoạn văn bắt đầu như cú pháp khối (# , - , + , 1. ) thì thoát để đọc lại vẫn là đoạn văn. */
    private static function lineStart(string $text): string
    {
        return preg_replace(['/^(\d+)([.)])(?=\s|$)/', '/^(#{1,6}|[-+])(?=\s|$)/'], ['$1\\\\$2', '\\\\$1'], $text);
    }

    private static function indent(string $text, string $first, string $rest): string
    {
        $lines = explode("\n", $text);

        return implode("\n", array_map(fn ($l, $i) => ($i ? ($l === '' ? rtrim($rest) : $rest) : $first).$l, $lines, array_keys($lines)));
    }

    // ---------- Chữ thuần (content_text để tìm kiếm) ----------

    public static function text(?array $doc): string
    {
        $blocks = [];
        $walk = function (array $nodes) use (&$walk, &$blocks) {
            foreach ($nodes as $n) {
                $inline = array_filter($n['content'] ?? [], fn ($c) => in_array($c['type'] ?? '', ['text', 'inlineMath', 'mention', 'hardBreak'], true));
                if ($inline && count($inline) === count($n['content'])) {
                    $blocks[] = self::plainOf($n['content']);
                } elseif (in_array($n['type'] ?? '', ['blockMath', 'codeBlock'], true)) {
                    $blocks[] = ($n['attrs']['latex'] ?? null) ?? self::plainOf($n['content'] ?? []);
                } else {
                    $walk($n['content'] ?? []);
                }
            }
        };
        $walk($doc['content'] ?? []);

        return implode("\n", array_filter($blocks, fn ($b) => $b !== ''));
    }

    private static function plainOf(array $nodes): string
    {
        return implode('', array_map(fn ($n) => match ($n['type'] ?? '') {
            'text' => $n['text'] ?? '',
            'hardBreak' => "\n",
            'inlineMath' => $n['attrs']['latex'] ?? '',
            'mention' => '@'.($n['attrs']['label'] ?? ''),
            default => self::plainOf($n['content'] ?? []),
        }, $nodes));
    }
}
