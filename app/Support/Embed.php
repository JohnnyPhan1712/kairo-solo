<?php

namespace App\Support;

/**
 * Tab Embed (Đợt 19): chỉ nhúng các nguồn cho phép, đổi link người dùng dán sang link nhúng của nguồn đó.
 * Link không thuộc danh sách thì trả null (giao diện báo "That link doesn't seem to be working").
 */
class Embed
{
    /** Tên nguồn hiện ở trang trống của tab; khóa trùng `source()`. */
    const SOURCES = ['youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'docs' => 'Google Docs', 'sheets' => 'Google Sheets', 'slides' => 'Google Slides',
        'figma' => 'Figma', 'canva' => 'Canva', 'loom' => 'Loom', 'tldraw' => 'tldraw'];

    public static function src(?string $url): ?string
    {
        $url = trim((string) $url);
        $parts = parse_url($url);
        if (! $parts || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || strlen($url) > 2048) {
            return null;
        }
        $host = strtolower(preg_replace('/^www\./', '', $parts['host']));
        $path = $parts['path'] ?? '';
        parse_str($parts['query'] ?? '', $q);
        $id = '[A-Za-z0-9_-]+';

        return match (true) {
            in_array($host, ['youtube.com', 'm.youtube.com']) && $path === '/watch' && preg_match("/^$id$/", $q['v'] ?? '') => 'https://www.youtube.com/embed/'.$q['v'],
            in_array($host, ['youtube.com', 'm.youtube.com']) && preg_match("#^/(?:embed|shorts|live)/($id)$#", $path, $m) => 'https://www.youtube.com/embed/'.$m[1],
            $host === 'youtu.be' && preg_match("#^/($id)$#", $path, $m) => 'https://www.youtube.com/embed/'.$m[1],
            $host === 'vimeo.com' && preg_match('#^/(\d+)$#', $path, $m) => 'https://player.vimeo.com/video/'.$m[1],
            $host === 'player.vimeo.com' && preg_match('#^/video/(\d+)$#', $path, $m) => 'https://player.vimeo.com/video/'.$m[1],
            // Google: /edit để sửa ngay trong khung (2026-12-05); sửa hay chỉ xem do quyền chia sẻ bên Google quyết. Khung không đăng nhập Google được: tệp không chia sẻ theo link thì dùng View source
            $host === 'docs.google.com' && preg_match("#^/(document|spreadsheets|presentation)/d/($id)#", $path, $m) => "https://docs.google.com/$m[1]/d/$m[2]/edit",
            $host === 'figma.com' && preg_match("#^/(file|design|proto|board)/$id#", $path) => 'https://www.figma.com/embed?embed_host=kairo&url='.rawurlencode($url),
            $host === 'canva.com' && preg_match("#^/design/($id)/($id)#", $path, $m) => "https://www.canva.com/design/$m[1]/$m[2]/view?embed",
            $host === 'loom.com' && preg_match("#^/(?:share|embed)/($id)$#", $path, $m) => 'https://www.loom.com/embed/'.$m[1],
            // ?embed=1 ẩn thanh bên của tldraw; bỏ ?d= (góc nhìn của người chép link)
            $host === 'tldraw.com' && preg_match("#^/f/($id)/?$#", $path, $m) => "https://www.tldraw.com/f/$m[1]?embed=1",
            default => null,
        };
    }
}
