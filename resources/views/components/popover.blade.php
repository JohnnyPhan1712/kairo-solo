@props(['panelClass' => 'w-64 p-1', 'align' => 'left', 'extraH' => 0, 'stay' => false])
{{-- Trigger (named slot, can use `open` and `toggle()`) plus a floating panel (default slot). Closes on outside click
     and Escape; opens upwards when there is no room below. See Alpine.data('popover') in resources/js/tasks/widgets.js.
     stay: a form someone types in. Only a press that starts outside, Escape or its own buttons close it: scrolling and resizing move it,
     and dragging out of it (selecting text) keeps it. --}}
<div x-data="popover({ right: {{ $align === 'right' ? 'true' : 'false' }}, stay: {{ $stay ? 'true' : 'false' }}, extraH: {{ (int) $extraH }} })" :data-pop-open="open ? '' : null" {{ $attributes->merge(['class' => 'relative']) }}>
    {{ $trigger }}
    <template x-if="open">
        <div x-ref="pop" :style="pos" class="panel-slide fixed z-40 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)] {{ $panelClass }}">
            {{ $slot }}
        </div>
    </template>
</div>
