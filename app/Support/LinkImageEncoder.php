<?php

namespace App\Support;

/**
 * WS7: Thu nhỏ và nén ảnh đính kèm/inline qua PHP GD cho tool MCP read_link.
 * Preset mặc định (WebP, cạnh dài tối đa 1280 px, chất lượng 80) được chọn sau khi đo thực nghiệm
 * trên ảnh chụp giao diện Kairo 2× Retina (List, Gantt, Board): ~35 KB raw (~47 KB base64), PSNR 40.3 dB,
 * 1.334 vision token, chữ UI 12 px sắc nét, nhỏ hơn 2.5× so với JPEG cùng kích thước.
 */
class LinkImageEncoder
{
    public const MAX_EDGE = 1280;

    public const QUALITY = 80;

    public const FALLBACK_EDGE = 1024;

    public const FALLBACK_QUALITY = 70;

    public const MAX_SINGLE_BYTES = 300_000;

    public const MAX_TOTAL_BYTES = 700_000;

    public const MAX_RAW_BYTES = 20_000_000; // trần 20 MB trước khi nạp vào RAM

    public const MAX_INPUT_PIXELS = 20_000_000; // chống decompression bomb (~80 MB RAM GD, vẫn dư ảnh 5K)

    /**
     * @return array{data: string, mime: string, width: int, height: int, bytes: int, tokens: int}|null
     */
    public function encode(string $binary): ?array
    {
        if ($binary === '' || ! extension_loaded('gd')) {
            return null;
        }

        $info = @getimagesizefromstring($binary);
        if (! is_array($info) || $info[0] < 1 || $info[1] < 1) {
            return null;
        }
        if ((int) $info[0] * (int) $info[1] > self::MAX_INPUT_PIXELS) {
            return null;
        }

        $src = @imagecreatefromstring($binary);
        if (! $src) {
            return null;
        }

        try {
            $first = $this->render($src, imagesx($src), imagesy($src), self::MAX_EDGE, self::QUALITY);
            if ($first && $first['bytes'] <= self::MAX_SINGLE_BYTES) {
                return $first;
            }

            // Ảnh nhiễu hoặc ảnh chụp độ tương phản cao vượt trần 1 ảnh: hạ bậc dần rồi áp trần cứng MAX_SINGLE_BYTES
            $smaller = $this->render($src, imagesx($src), imagesy($src), self::FALLBACK_EDGE, self::FALLBACK_QUALITY);
            if ($smaller && $smaller['bytes'] <= self::MAX_SINGLE_BYTES) {
                return $smaller;
            }

            $tiny = $this->render($src, imagesx($src), imagesy($src), 800, 60);

            return ($tiny && $tiny['bytes'] <= self::MAX_SINGLE_BYTES) ? $tiny : null;
        } finally {
            imagedestroy($src);
        }
    }

    /**
     * @return array{data: string, mime: string, width: int, height: int, bytes: int, tokens: int}|null
     */
    private function render(\GdImage $src, int $sw, int $sh, int $maxEdge, int $quality): ?array
    {
        $long = max($sw, $sh);
        $scale = $long > $maxEdge ? $maxEdge / $long : 1.0;
        $w = max(1, (int) round($sw * $scale));
        $h = max(1, (int) round($sh * $scale));

        $canvas = imagecreatetruecolor($w, $h);
        if (! $canvas) {
            return null;
        }

        try {
            // Đổ nền trắng trước để ảnh PNG/WebP có kênh alpha (chụp màn hình/sơ đồ) luôn dễ đọc
            $white = imagecolorallocate($canvas, 255, 255, 255);
            if ($white !== false) {
                imagefill($canvas, 0, 0, $white);
            }
            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $w, $h, $sw, $sh);

            $useWebp = function_exists('imagewebp');
            ob_start();
            $ok = $useWebp
                ? @imagewebp($canvas, null, $quality)
                : @imagejpeg($canvas, null, $quality);
            $data = (string) ob_get_clean();

            if (! $ok || $data === '') {
                return null;
            }

            return [
                'data' => $data,
                'mime' => $useWebp ? 'image/webp' : 'image/jpeg',
                'width' => $w,
                'height' => $h,
                'bytes' => strlen($data),
                'tokens' => (int) (ceil($w / 28) * ceil($h / 28)),
            ];
        } finally {
            imagedestroy($canvas);
        }
    }
}
