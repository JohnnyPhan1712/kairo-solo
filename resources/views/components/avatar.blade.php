@props(['name', 'size' => 24])
@php
    $initials = collect(explode(' ', $name))->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('');
@endphp
<span {{ $attributes->merge(['class' => 'inline-grid place-items-center rounded-full bg-raised text-fg-2 font-bold shrink-0 shadow-[inset_0_0_0_1px_var(--line-strong)]']) }} style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.4) }}px" title="{{ $name }}">{{ $initials }}</span>
