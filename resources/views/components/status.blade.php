@props(['value', 'label' => true])
@php
    $map = [
        'inbox' => ['inbox', 'Inbox', 'text-fg-2'],
        'todo' => ['circle', 'To do', 'text-fg-2'],
        'done' => ['circle-check', 'Done', 'text-ok'],
    ];
    [$icon, $text, $tone] = $map[$value] ?? $map['todo'];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 whitespace-nowrap $tone"]) }}>
    <x-icon :name="$icon" :size="15" />
    @if($label)<span class="text-fg-2">{{ $text }}</span>@endif
</span>
