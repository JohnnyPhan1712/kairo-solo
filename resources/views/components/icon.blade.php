{{-- Icon mới: lấy SVG từ lucide.dev (ISC, giữ dòng @license), lưu vào resources/svg/icons/<tên>.svg --}}
@props(['name', 'size' => 16, 'stroke' => 1.75])
@php
    $path = resource_path("svg/icons/{$name}.svg");
    $svg = is_file($path) ? file_get_contents($path) : '';
    $inner = preg_match('/<svg[^>]*>(.*)<\/svg>/s', $svg, $m) ? $m[1] : '';
@endphp
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} xmlns="http://www.w3.org/2000/svg" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $inner !!}</svg>
