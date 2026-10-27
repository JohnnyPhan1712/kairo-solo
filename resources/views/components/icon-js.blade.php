@props(['expr', 'size' => 16])
{{-- Icon whose name lives in Alpine state, e.g. <x-icon-js expr="v.icon" />. Draws a symbol from the sprite in the shell,
     so the name must be in that list. --}}
<svg {{ $attributes->merge(['class' => 'shrink-0']) }} width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><use :href="'#i-' + ({{ $expr }})"></use></svg>
