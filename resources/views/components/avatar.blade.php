@props(['name', 'size' => 24])
@php
    $initials = collect(explode(' ', $name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
    // Màu theo tên như Asana, cùng công thức với avIndex() ở resources/js/common/utils.js
    $h = 0;
    foreach (mb_str_split($name) as $ch) {
        $h = ($h * 31 + mb_ord($ch)) % 9973;
    }
@endphp
<span {{ $attributes->merge(['class' => 'avatar inline-grid place-items-center rounded-full font-bold shrink-0']) }} data-av="{{ $h % 14 }}" data-person="{{ $name }}" x-data :data-away="window.avAway?.(@js($name)) ? '' : null" style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.4) }}px" title="{{ $name }}">{{ $initials }}</span>
