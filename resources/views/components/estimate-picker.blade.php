@props(['task' => 't', 'align' => 'right'])
{{-- Estimate (estimate_minutes), như "Time estimate" của SP: chọn nhanh 15m–4h hoặc gõ 45m, 1h 30m. Một popup dùng chung cho
     panel việc, dòng Planner và cột Estimate của My tasks (Đợt 17). Trigger là slot, dùng được `open`, `toggle()`. --}}
<x-popover panel-class="w-64 p-3" :align="$align" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <div role="dialog" aria-label="Estimate" @click.stop>
        <p class="mb-2 text-[12px] font-semibold text-fg-3">How long will it take?</p>
        <div class="grid grid-cols-4 gap-1.5">
            @foreach ([15, 30, 45, 60, 90, 120, 180, 240] as $m)
                <button type="button" class="h-8 rounded-md border border-line-strong text-[12px] num hover:bg-hover" :class="{{ $task }}.estimate === {{ $m }} && '!border-accent bg-accent-soft font-semibold'" @click="$store.tasks.setEstimate({{ $task }}, { value: '{{ $m }}' }); close()">{{ $m < 60 ? $m . 'm' : intdiv($m, 60) . 'h' . ($m % 60 ? ' ' . $m % 60 . 'm' : '') }}</button>
            @endforeach
        </div>
        <form class="mt-2.5 flex items-center gap-2" @submit.prevent="$store.tasks.setEstimate({{ $task }}, $refs.estIn); close()">
            <input x-ref="estIn" class="input !h-8 min-w-0 flex-1 num" :value="$store.tasks.fmtMins({{ $task }}.estimate)" placeholder="Custom, e.g. 1h 15m" aria-label="Custom estimate, for example 1h 15m">
            <x-btn size="sm" variant="primary" type="submit">Set</x-btn>
        </form>
        <button type="button" x-show="{{ $task }}.estimate" class="btn btn-quiet btn-sm mt-2 -ml-2 text-fg-3" @click="$store.tasks.setEstimate({{ $task }}, { value: '' }); close()">Clear estimate</button>
    </div>
</x-popover>
