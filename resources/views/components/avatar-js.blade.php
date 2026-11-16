@props(['expr', 'size' => 24])
{{-- Avatar for a name that lives in Alpine state, e.g. <x-avatar-js expr="t.assignee" />. Initials come from the tasks store,
     the color from avIndex() (resources/js/common/utils.js), the same as <x-avatar>. --}}
<span {{ $attributes->merge(['class' => 'avatar inline-grid place-items-center rounded-full font-bold shrink-0']) }} :data-av="avIndex({{ $expr }})" :data-person="{{ $expr }}" :data-away="window.avAway?.({{ $expr }}) ? '' : null"
      style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.4) }}px" :title="{{ $expr }}" x-text="$store.tasks ? $store.tasks.initials({{ $expr }}) : String({{ $expr }} || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase()"></span>
