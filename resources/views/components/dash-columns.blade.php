@props(['rows', 'cols', 'caption', 'unit' => 'Time', 'pick' => null])
{{-- Biểu đồ cột của Dashboard (DB8): mỗi kỳ một cột, kỳ hiện tại đậm. $rows (Alpine): { key, label, foot, sub, cap, text, h (%), now }.
     Rê chuột hoặc phím mũi tên hiện giá trị; bảng ẩn cho trình đọc màn hình. $pick (Alpine, dùng `d`): bấm cột mở danh sách. --}}
<div x-data="{ tip: null }" {{ $attributes }}>
    <div @if (! $pick) tabindex="0" role="img" aria-label="{{ $caption }}. Use the arrow keys for each value." @focus="tip = {{ $cols - 1 }}" @blur="tip = null"
         @keydown.left.prevent="tip = Math.max(0, (tip ?? {{ $cols }}) - 1)" @keydown.right.prevent="tip = Math.min({{ $cols - 1 }}, (tip ?? -1) + 1)" @endif
         class="grid h-40 gap-2 rounded-sm border-b border-line-strong max-md:gap-1" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr))">
        <template x-for="(d, i) in {{ $rows }}" :key="d.key">
            <div class="relative flex h-full min-w-0 flex-col items-center justify-end" @pointerenter="tip = i" @pointerleave="tip = null">
                <span class="mb-1 text-[12px] whitespace-nowrap text-fg-2 num max-md:text-[10px]" :class="tip === i && 'font-semibold text-fg'" x-text="d.cap"></span>
                @if ($pick)
                    <button type="button" x-show="d.h" class="dash-grow w-full max-w-9 rounded-t-[4px] hover:bg-accent-text" :class="d.now ? 'bg-accent' : 'bg-accent/50'" :style="{ height: 'calc((100% - 1.5rem) * ' + d.h / 100 + ')' }"
                            @focus="tip = i" @blur="tip = null" @click="{{ $pick }}" :aria-label="d.label + ': ' + d.text + '. Show them'"></button>
                @else
                    <span x-show="d.h" class="dash-grow w-full max-w-9 rounded-t-[4px]" :class="d.now || tip === i ? 'bg-accent' : 'bg-accent/50'" :style="{ height: 'calc((100% - 1.5rem) * ' + d.h / 100 + ')' }"></span>
                @endif
                <div x-show="tip === i" x-cloak class="pointer-events-none absolute top-0 z-10 rounded-md border border-line-strong bg-raised px-3 py-2 text-[12px] whitespace-nowrap shadow-[0_12px_28px_-10px_var(--shade)]" :class="i < {{ intdiv($cols, 2) }} ? 'left-1/2' : 'right-1/2'" aria-hidden="true">
                    <p class="text-fg-3" x-text="d.label"></p>
                    <p class="font-semibold num" x-text="d.text"></p>
                </div>
            </div>
        </template>
    </div>
    <div class="mt-2 grid gap-2 text-center text-[11px] text-fg-3 max-md:gap-1" style="grid-template-columns: repeat({{ $cols }}, minmax(0, 1fr))" aria-hidden="true">
        <template x-for="d in {{ $rows }}" :key="d.key">
            <div :class="d.now && 'font-semibold text-fg'"><span class="block" x-text="d.foot"></span><span class="block num" x-text="d.sub"></span></div>
        </template>
    </div>
    @if (! $pick)
        <table class="sr-only">
            <caption>{{ $caption }}</caption>
            <thead><tr><th scope="col">Period</th><th scope="col">{{ $unit }}</th></tr></thead>
            <tbody><template x-for="d in {{ $rows }}" :key="d.key"><tr><th scope="row" x-text="d.label"></th><td x-text="d.text"></td></tr></template></tbody>
        </table>
    @endif
</div>
