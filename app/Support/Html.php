<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

/**
 * Đợt 14: mô tả của việc soạn bằng editor của Page (Tiptap) lưu HTML trong cột tasks.description cũ (không migration).
 * Mô tả cũ, từ email, .ics, CSV là chữ thường: nhận ra bằng thẻ khối đầu tiên (cùng luật với isHtml trong editor.js).
 */
class Html
{
    // Thẻ và thuộc tính editor sinh ra (StarterKit, Highlight, Image, TaskList, Table); thẻ khác bỏ vỏ, giữ chữ
    const ALLOWED = [
        'p' => [], 'br' => [], 'strong' => [], 'b' => [], 'em' => [], 'i' => [], 's' => [], 'u' => [], 'code' => [], 'pre' => [],
        'mark' => [], 'blockquote' => [], 'hr' => [], 'h1' => [], 'h2' => [], 'h3' => [], 'ul' => ['data-type'], 'ol' => ['start'],
        'li' => ['data-type', 'data-checked'], 'a' => ['href'], 'img' => ['src', 'alt', 'width'], 'table' => [], 'thead' => [], 'tbody' => [],
        'tr' => [], 'th' => ['colspan', 'rowspan', 'colwidth', 'data-align', 'data-bg'], 'td' => ['colspan', 'rowspan', 'colwidth', 'data-align', 'data-bg'], 'label' => [], 'span' => ['data-mention', 'data-type', 'data-latex'],
        'div' => ['data-type', 'data-latex', 'data-callout', 'data-cols'], // công thức (block-math), callout, bố cục cột
        'input' => ['type', 'checked'],
    ];

    // Bỏ hẳn cả nội dung
    const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'template', 'svg', 'math', 'noscript', 'textarea', 'select', 'head', 'title'];

    public static function isHtml(?string $v): bool
    {
        return (bool) preg_match('/^\s*<(p|h[1-6]|ul|ol|blockquote|pre|table|hr|img|div)[\s>\/]/i', (string) $v); // div: khối công thức
    }

    /** Lọc theo danh sách cho phép bằng cách dựng cây mới (không xóa trên cây cũ); href, src chỉ http(s), mailto, đường dẫn trong site. */
    public static function clean(string $html): string
    {
        $src = new DOMDocument;
        $prev = libxml_use_internal_errors(true);
        $src->loadHTML('<?xml encoding="UTF-8"><html><body>'.$html.'</body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $out = new DOMDocument('1.0', 'UTF-8');
        $root = $out->createElement('div');
        self::copy($src->getElementsByTagName('body')->item(0), $root, $out);

        $html = '';
        foreach ($root->childNodes as $n) {
            $html .= $out->saveHTML($n);
        }

        return $html;
    }

    private static function copy(?DOMNode $from, DOMNode $to, DOMDocument $out): void
    {
        foreach ($from?->childNodes ?? [] as $n) {
            if ($n instanceof DOMText) {
                $to->appendChild($out->createTextNode($n->data));

                continue;
            }
            if (! $n instanceof DOMElement || in_array($tag = strtolower($n->tagName), self::DROP, true)) {
                continue; // chú thích, lệnh xử lý, thẻ nguy hiểm
            }
            if ($tag === 'input' && $n->getAttribute('type') !== 'checkbox') {
                continue; // chỉ ô tích của checklist
            }
            if (! isset(self::ALLOWED[$tag])) {
                self::copy($n, $to, $out);

                continue;
            }
            $el = $out->createElement($tag);
            foreach (self::ALLOWED[$tag] as $attr) {
                $v = $n->getAttribute($attr);
                $ok = $n->hasAttribute($attr) && match ($attr) {
                    'href' => (bool) preg_match('#^(https?://|mailto:|/(?![/\\\\]))#i', trim($v)),
                    'src' => (bool) preg_match('#^/(?![/\\\\])#', trim($v)), // ảnh chỉ là tệp đã tải lên, không ảnh ngoài (theo dõi)
                    'type' => $v === 'checkbox',
                    'width' => (bool) preg_match('/^[1-9]\d{1,3}$/', $v), // Đợt 23: độ rộng ảnh (px) kéo ở editor
                    'colwidth' => (bool) preg_match('/^[1-9]\d{1,3}(?:,[1-9]\d{1,3})*$/', $v), // WS5: độ rộng cột bảng (px) kéo ở editor
                    'data-align' => in_array($v, ['left', 'center', 'right'], true),
                    'data-bg' => in_array($v, ['gray', 'blue', 'green', 'amber', 'red', 'purple', 'pink', 'teal'], true),
                    'data-mention' => ctype_digit($v), // Đợt 24: id người được nhắc
                    // 2026-11-22: ul/li là checklist; span/div chỉ nhận loại công thức, callout, columns/column
                    'data-type' => in_array($tag, ['ul', 'li'], true) || ($tag === 'span' && $v === 'inline-math') || ($tag === 'div' && in_array($v, ['block-math', 'callout', 'columns', 'column'], true)),
                    'data-latex' => in_array($n->getAttribute('data-type'), ['inline-math', 'block-math'], true) && mb_strlen($v) <= 2000,
                    'data-callout' => $tag === 'div' && $n->getAttribute('data-type') === 'callout' && in_array($v, ['note', 'tip', 'warning', 'caution'], true),
                    'data-cols' => $tag === 'div' && $n->getAttribute('data-type') === 'columns' && in_array($v, ['2', '3'], true),
                    default => true,
                };
                if ($ok) {
                    $el->setAttribute($attr, $v);
                }
            }
            self::copy($n, $el, $out);
            $to->appendChild($el);
        }
    }

    /** Chữ thuần cho chỗ không vẽ HTML (Inbox, Schedule, tooltip): mỗi khối một dòng; chữ thường giữ nguyên. */
    public static function plain(?string $v): string
    {
        $v = (string) $v;
        if (! self::isHtml($v)) {
            return $v;
        }
        // 2026-11-22: công thức không có chữ bên trong, hiện mã LaTeX giữa hai dấu $
        $v = preg_replace_callback('#<(span|div)\b[^>]*\bdata-latex="([^"]*)"[^>]*>.*?</\1>#is', fn ($m) => '$'.$m[2].'$'.(strtolower($m[1]) === 'div' ? "\n" : ''), $v);
        $v = preg_replace('#<br\s*/?>|</(p|h[1-6]|li|blockquote|pre|tr|div)>#i', "\n", $v);

        return trim(preg_replace("/\n{2,}/", "\n", html_entity_decode(strip_tags($v), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    /** BR04.05: chữ thuần để tìm kiếm (tasks.description_text, comments.body_text, messages.body_text), cắt vừa cột TEXT 64 KB. */
    public static function searchText(?string $v): ?string
    {
        $v = self::plain($v);

        return $v === '' ? null : mb_strcut($v, 0, 65535, 'UTF-8');
    }

    /**
     * S4: mọi bình luận và mô tả lưu ra một trong hai dạng an toàn với x-html: HTML đã lọc, hoặc chữ không có dạng thẻ.
     * Chữ thường có dạng thẻ (`<` liền chữ cái, /, !, ?) thành đoạn văn đã thoát ký tự, mỗi dòng một <p> như asHtml của editor.js.
     */
    public static function safe(string $v): string
    {
        if (self::isHtml($v)) {
            return self::clean($v);
        }

        return preg_match('#<[a-z/!?]#i', $v) ? implode('', array_map(fn ($l) => '<p>'.e($l).'</p>', preg_split('/\R/', $v))) : $v;
    }

    /** Giá trị lưu vào tasks.description: rỗng thành null, còn lại qua safe(). */
    public static function description(?string $v): ?string
    {
        return $v === null || trim($v) === '' ? null : self::safe($v);
    }
}
