<?php

/*
 * Đánh số lại đặc tả `docs/nghiep-vu/` và sửa mọi chỗ dẫn mã, tên file trong docs, code, test (cách dùng: README ở đó).
 * Thứ tự module = thứ tự dòng của bảng "## Module" trong README; thứ tự BR, UC = vị trí trong file module.
 *   php tools/danh-so.php           sửa
 *   php tools/danh-so.php --check   chỉ báo lệch, thoát 1
 */

const DIR = 'docs/nghiep-vu';

$check = in_array('--check', $argv, true);
$root = array_values(array_filter(array_slice($argv, 1), fn ($a) => $a !== '--check'))[0] ?? dirname(__DIR__);

function stop(array $errors): never
{
    fwrite(STDERR, implode("\n", array_unique($errors))."\n");
    exit(1);
}

if (! is_dir($root.'/'.DIR) || ! chdir($root)) {
    stop(['Không thấy '.DIR." trong $root"]);
}

// 1. Module theo thứ tự bảng README
$readme = (string) file_get_contents(DIR.'/README.md');
preg_match_all('/^\| \[[^\]]+\]\(((?:\d{2}-)?([a-z0-9-]+)\.md)\) \| ([^|\r\n]*) \|.*$/mu', $readme, $rows, PREG_SET_ORDER);
$listed = array_column($rows, 1);
$slugs = array_column($rows, 2);
$onDisk = array_values(array_diff(array_map('basename', glob(DIR.'/*.md')), ['README.md']));
$errors = [
    ...array_map(fn ($f) => "Bảng Module ghi $f nhưng không có file", array_diff($listed, $onDisk)),
    ...array_map(fn ($f) => "$f chưa có dòng trong bảng Module của README", array_diff($onDisk, $listed)),
];
if ($rows === [] || $errors || count(array_unique($slugs)) < count($slugs)) {
    stop($errors ?: ['Không đọc được bảng Module của README, hoặc hai file trùng tên']);
}

// 2. Mã mới theo vị trí
$map = $names = $cells = [];
foreach ($rows as $i => [, $file, $slug, $scope]) {
    $text = (string) file_get_contents(DIR."/$file");
    $module = sprintf('%02d', $i + 1);
    $names[$slug] = "$module-$slug.md";
    $ranges = [];
    foreach (['UC' => '### ', 'BR' => '- \*\*'] as $kind => $prefix) {
        preg_match_all("/^$prefix($kind\d{2}\.\d{2})\. /m", $text, $m);
        foreach ($m[1] as $j => $old) {
            if (isset($map[$old])) {
                $errors[] = "$old định nghĩa hai lần ($file)";
            }
            $map[$old] = sprintf('%s%s.%02d', $kind, $module, $j + 1);
        }
        $n = count($m[1]);
        $ranges[] = $n === 0 ? '' : "$kind$module.01".($n > 1 ? sprintf('–%s%s.%02d', $kind, $module, $n) : '');
        // Định nghĩa viết sai dạng (BR?, BR1.2, thiếu dấu chấm) sẽ bị bỏ sót nếu không báo
        if (preg_match_all("/^$prefix$kind(?!\d{2}\.\d{2}\. ).{0,20}/mu", $text, $wrong)) {
            array_push($errors, ...array_map(fn ($w) => "$file: định nghĩa sai dạng \"$w\"", $wrong[0]));
        }
    }
    $cells[$slug] = "| [$names[$slug]]($names[$slug]) | $scope | $ranges[0] | $ranges[1] |";
}

// 3. Sửa chỗ dẫn ở mọi file văn bản (trừ báo cáo, ghi chú; riêng bảng tra mã cũ vẫn sửa)
$list = shell_exec('git ls-files -z --cached --others --exclude-standard -- . ":!docs/ghi-chu" ":!docs/bao-cao" ":!.claude" ":!*-lock.json" ":!*.lock"');
$list = array_unique(array_filter(explode(chr(0), (string) $list)));
if ($list === []) {
    stop(['git ls-files không trả về file nào']); // quét rỗng mà báo đạt là sai
}
$alt = implode('|', $slugs);
$writes = [];
foreach ([...$list, 'docs/ghi-chu/ma-cu.md'] as $path) {
    if (! is_file($path) || str_contains($raw = (string) file_get_contents($path), "\0") || ! mb_check_encoding($raw, 'UTF-8')) {
        continue;
    }
    $text = $raw;
    if ($path === DIR.'/README.md') {
        foreach ($rows as [$line,, $slug]) {
            $text = str_replace(rtrim($line), "{{module:$slug}}", $text); // giữ chỗ: mã mới không bị đổi lần nữa
        }
    }
    $text = preg_replace_callback('/\b(?:BR|UC)\d{2}\.\d{2}\b/', function ($m) use ($map, $path, &$errors) {
        if (! isset($map[$m[0]])) {
            $errors[] = "$path: $m[0] chưa được định nghĩa ở module nào";
        }

        return $map[$m[0]] ?? $m[0];
    }, $text);
    $text = preg_replace_callback("/(?<![\w-])(?:\d{2}-)?($alt)\.md\b/", fn ($m) => $names[$m[1]], $text);
    $text = $path === DIR.'/README.md' ? preg_replace_callback('/\{\{module:([a-z0-9-]+)\}\}/', fn ($m) => $cells[$m[1]], $text) : $text;
    if ($path !== 'docs/ghi-chu/ma-cu.md' && preg_match_all('/\b(?:BR|UC)\d{2,3}\b(?!\.\d{2}\b)/', $text, $m)) {
        array_push($errors, ...array_map(fn ($c) => "$path: $c là mã kiểu cũ (tra docs/ghi-chu/ma-cu.md)", $m[0]));
    }
    if ($text !== $raw) {
        $writes[$path] = [$raw, $text];
    }
}
if ($errors) {
    stop($errors);
}

$renames = array_filter(array_combine($listed, array_values($names)), fn ($new, $old) => $new !== $old, ARRAY_FILTER_USE_BOTH);
if ($check) {
    if ($writes || $renames) {
        stop(['Đặc tả lệch số, chạy: php tools/danh-so.php', ...array_keys($writes), ...array_keys($renames)]);
    }
    exit(0);
}
// Ghi dở giữa chừng thì lần chạy sau đánh số sai: một bước lỗi là trả lại mọi thứ đã đổi
$undo = [];
$fail = function (string $what) use (&$undo): never {
    $left = array_filter(array_reverse($undo), fn ($step) => $step() === false);
    stop([$what.($left ? ': có file không trả lại được, xem git status, git restore trước khi chạy lại' : ': đã trả lại như cũ; chạy lại')]);
};
foreach ($writes as $path => [$raw, $text]) {
    $undo[] = fn () => @file_get_contents($path) === $raw || @file_put_contents($path, $raw) !== false;
    if (@file_put_contents($path, $text) !== strlen($text)) {
        $fail("Không ghi được $path");
    }
}
foreach ($renames as $old => $new) {
    if (! @rename(DIR."/$old", DIR."/$new")) {
        $fail("Không đổi được tên $old");
    }
    $undo[] = fn () => @rename(DIR."/$new", DIR."/$old");
}
echo 'Sửa '.count($writes).' file, đổi tên '.count($renames)." file.\n";
