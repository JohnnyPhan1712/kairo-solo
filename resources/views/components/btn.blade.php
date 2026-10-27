@props(['variant' => 'default', 'size' => null, 'icon' => null, 'href' => null, 'type' => 'button'])
@php
    $cls = 'btn' . match ($variant) {
        'primary' => ' btn-primary',
        'quiet' => ' btn-quiet',
        'danger' => ' btn-danger',
        default => '',
    } . ($size === 'sm' ? ' btn-sm' : '');
@endphp
@if($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<x-icon :name="$icon" :size="15" />@endif{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $cls]) }}>@if($icon)<x-icon :name="$icon" :size="15" />@endif{{ $slot }}</button>
@endif
