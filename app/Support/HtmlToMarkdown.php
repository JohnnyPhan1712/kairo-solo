<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * WS7: Đổi mô tả HTML của việc (Tiptap / Html::clean) sang Markdown gọn sạch cho tool MCP read_link,
 * giữ cấu trúc tiêu đề, danh sách, checklist, bảng, code, link, công thức LaTeX, ảnh và @mention.
 */
class HtmlToMarkdown
{
    public static function convert(?string $value): string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return '';
        }
        if (! Html::isHtml($value)) {
            return $value;
        }

        $doc = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><html><body>'.$value.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $body = $doc->getElementsByTagName('body')->item(0);
        if (! $body) {
            return Html::plain($value);
        }

        $out = trim(self::blocks($body));

        return preg_replace("/\n{3,}/", "\n\n", $out) ?? $out;
    }

    private static function blocks(DOMNode $parent): string
    {
        $parts = [];
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $t = trim($node->data);
                if ($t !== '') {
                    $parts[] = $t;
                }

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }
            $chunk = self::block($node);
            if ($chunk !== '') {
                $parts[] = $chunk;
            }
        }

        return implode("\n\n", $parts);
    }

    private static function block(DOMElement $el): string
    {
        $tag = strtolower($el->tagName);

        if ($tag === 'div' && $el->getAttribute('data-type') === 'block-math') {
            $tex = trim($el->getAttribute('data-latex'));

            return $tex !== '' ? '$$'.$tex.'$$' : '';
        }
        if ($tag === 'div' && $el->getAttribute('data-type') === 'callout') {
            $kind = strtolower($el->getAttribute('data-callout') ?: 'note');
            $tagLabel = '[!'.strtoupper(in_array($kind, ['note', 'tip', 'warning', 'caution'], true) ? $kind : 'note').']';
            $body = self::blocks($el);

            return $body === '' ? '> '.$tagLabel : '> '.$tagLabel."\n".self::indent($body, '> ');
        }
        if ($tag === 'div' && $el->getAttribute('data-type') === 'columns') {
            $parts = ['<!-- columns -->'];
            foreach ($el->childNodes as $child) {
                if ($child instanceof DOMElement && strtolower($child->tagName) === 'div' && $child->getAttribute('data-type') === 'column') {
                    $parts[] = '<!-- column -->';
                    $body = self::blocks($child);
                    if ($body !== '') {
                        $parts[] = $body;
                    }
                }
            }
            $parts[] = '<!-- /columns -->';

            return implode("\n\n", $parts);
        }

        return match ($tag) {
            'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => str_repeat('#', (int) $tag[1]).' '.trim(self::inline($el)),
            'p' => trim(self::inline($el)),
            'hr' => '---',
            'pre' => "```\n".rtrim($el->textContent, "\n")."\n```",
            'blockquote' => self::indent(self::blocks($el), '> '),
            'ul', 'ol' => self::listBlock($el, $tag === 'ol'),
            'table' => self::tableBlock($el),
            'img' => self::imgMd($el),
            default => self::blocks($el) ?: trim(self::inline($el)),
        };
    }

    private static function listBlock(DOMElement $list, bool $ordered): string
    {
        $isTask = $list->getAttribute('data-type') === 'taskList';
        $start = max(1, (int) ($list->getAttribute('start') ?: 1));
        $lines = [];
        $i = 0;

        foreach ($list->childNodes as $child) {
            if (! $child instanceof DOMElement || strtolower($child->tagName) !== 'li') {
                continue;
            }
            $prefix = $isTask
                ? ($child->getAttribute('data-checked') === 'true' ? '- [x] ' : '- [ ] ')
                : ($ordered ? ($start + $i).'. ' : '- ');
            $i++;
            $body = self::listItem($child);
            if ($body === '') {
                continue;
            }
            $pad = str_repeat(' ', $isTask ? 2 : strlen($prefix));
            $sub = explode("\n", $body);
            $lines[] = implode("\n", array_map(fn ($l, $k) => ($k === 0 ? $prefix : $pad).$l, $sub, array_keys($sub)));
        }

        return implode("\n", $lines);
    }

    private static function listItem(DOMElement $li): string
    {
        $parts = [];
        foreach ($li->childNodes as $child) {
            if ($child instanceof DOMText) {
                $t = trim($child->data);
                if ($t !== '') {
                    $parts[] = $t;
                }

                continue;
            }
            if (! $child instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($child->tagName);
            if ($tag === 'label' || $tag === 'input') {
                continue; // ô tích checklist của Tiptap đã đọc qua data-checked
            }
            $chunk = $tag === 'p' ? trim(self::inline($child)) : self::block($child);
            if ($chunk !== '') {
                $parts[] = $chunk;
            }
        }

        return implode("\n", $parts);
    }

    private static function tableBlock(DOMElement $table): string
    {
        $rows = [];
        $aligns = [];
        foreach ($table->getElementsByTagName('tr') as $tr) {
            $cells = [];
            $col = 0;
            foreach ($tr->childNodes as $cell) {
                if (! $cell instanceof DOMElement || ! in_array(strtolower($cell->tagName), ['th', 'td'], true)) {
                    continue;
                }
                $a = $cell->getAttribute('data-align');
                if (! isset($aligns[$col]) && in_array($a, ['left', 'center', 'right'], true)) {
                    $aligns[$col] = $a;
                }
                $txt = preg_replace('/\s*\n\s*/', ' ', trim(self::blocks($cell) ?: self::inline($cell))) ?? '';
                $cells[] = str_replace('|', '\|', $txt);
                $col++;
            }
            if ($cells) {
                $rows[] = $cells;
            }
        }
        if (! $rows) {
            return '';
        }
        $width = max(array_map('count', $rows));
        $seps = [];
        for ($i = 0; $i < $width; $i++) {
            $seps[] = match ($aligns[$i] ?? null) {
                'left' => ':---',
                'center' => ':---:',
                'right' => '---:',
                default => '---',
            };
        }
        $fmt = fn (array $r) => '| '.implode(' | ', array_pad($r, $width, '')).' |';
        $head = array_shift($rows);

        return implode("\n", [$fmt($head), '| '.implode(' | ', $seps).' |', ...array_map($fmt, $rows)]);
    }

    private static function inline(DOMNode $parent): string
    {
        $out = '';
        foreach ($parent->childNodes as $node) {
            if ($node instanceof DOMText) {
                $out .= $node->data;

                continue;
            }
            if (! $node instanceof DOMElement) {
                continue;
            }
            $tag = strtolower($node->tagName);
            if ($tag === 'span' && $node->getAttribute('data-type') === 'inline-math') {
                $tex = trim($node->getAttribute('data-latex'));
                $out .= $tex !== '' ? '$'.$tex.'$' : '';

                continue;
            }
            if ($tag === 'span' && $node->hasAttribute('data-mention')) {
                $out .= trim($node->textContent);

                continue;
            }
            $out .= match ($tag) {
                'br' => "  \n",
                'strong', 'b' => self::wrap(self::inline($node), '**'),
                'em', 'i' => self::wrap(self::inline($node), '*'),
                's' => self::wrap(self::inline($node), '~~'),
                'code' => '`'.str_replace('`', '\`', $node->textContent).'`',
                'a' => self::linkMd($node),
                'img' => self::imgMd($node),
                default => self::inline($node),
            };
        }

        return $out;
    }

    private static function linkMd(DOMElement $a): string
    {
        $href = trim($a->getAttribute('href'));
        $text = trim(self::inline($a));
        if ($href === '') {
            return $text;
        }

        return '['.($text !== '' ? $text : $href).']('.$href.')';
    }

    private static function imgMd(DOMElement $img): string
    {
        $src = trim($img->getAttribute('src'));
        if ($src === '') {
            return '';
        }
        $alt = str_replace(['[', ']'], '', trim($img->getAttribute('alt')));

        return '!['.$alt.']('.$src.')';
    }

    private static function wrap(string $text, string $mark): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return '';
        }
        $lead = preg_match('/^\s+/', $text, $m) ? $m[0] : '';
        $trail = preg_match('/\s+$/', $text, $m) ? $m[0] : '';

        return $lead.$mark.$trimmed.$mark.$trail;
    }

    private static function indent(string $text, string $prefix): string
    {
        if ($text === '') {
            return '';
        }

        return implode("\n", array_map(fn ($l) => $prefix.$l, explode("\n", $text)));
    }
}
