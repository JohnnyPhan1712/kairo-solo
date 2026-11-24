@props(['panelClass' => 'w-64 p-1', 'align' => 'left'])
{{-- Trigger (named slot, can use `open` and `toggle()`) plus a floating panel (default slot). Closes on outside click
     and Escape; opens upwards when there is no room below. See Alpine.data('popover') in resources/js/tasks/widgets.js. --}}
<div x-data="popover({ right: {{ $align === 'right' ? 'true' : 'false' }} })" @click.outside="close()" @popover-open.window="open && !$el.contains($event.detail) && close()" @keydown.escape="open && ($event.stopPropagation(), close(), $el.querySelector('button')?.focus())" @scroll.window.capture="open && close()" @resize.window="close()" {{ $attributes->merge(['class' => 'relative']) }}>
    {{ $trigger }}
    <div x-cloak x-show="open" x-ref="pop" :style="pos" class="panel-slide fixed z-40 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)] {{ $panelClass }}">
        {{ $slot }}
    </div>
</div>
