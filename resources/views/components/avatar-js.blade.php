@props(['expr', 'size' => 24])
{{-- Avatar for a name that lives in Alpine state, e.g. <x-avatar-js expr="t.assignee" />. Initials come from the tasks store. --}}
<span {{ $attributes->merge(['class' => 'inline-grid place-items-center rounded-full bg-raised text-fg-2 font-bold shrink-0 shadow-[inset_0_0_0_1px_var(--line-strong)]']) }}
      style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.4) }}px" :title="{{ $expr }}" x-text="$store.tasks ? $store.tasks.initials({{ $expr }}) : String({{ $expr }} || '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase()"></span>
