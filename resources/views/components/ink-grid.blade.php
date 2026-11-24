@props(['value', 'pick'])
{{-- Bảng 16 màu như Asana (2 hàng × 8, thứ tự App\Models\Project::INKS). value: biểu thức Alpine của màu đang chọn (số hoặc chuỗi như "4" từ seeder);
     pick: hàm Alpine nhận số màu, ví dụ <x-ink-grid value="o.color" pick="(c) => o.color = c" />. --}}
<div {{ $attributes->merge(['class' => 'grid grid-cols-[repeat(8,1.5rem)] gap-1.5']) }}>
    @foreach (\App\Models\Project::INKS as $c => $label)
        <button type="button" role="menuitemradio" :aria-checked="Number({{ $value }}) === {{ $c }}" @click="({{ $pick }})({{ $c }})" aria-label="{{ $label }}" title="{{ $label }}"
                class="route-{{ $c }} grid size-6 place-items-center rounded-md bg-[var(--ink)] outline-offset-2 hover:outline-2 hover:outline-line-strong aria-checked:outline-2 aria-checked:outline-fg focus-visible:outline-2 focus-visible:outline-accent">
            <x-icon name="check" :size="14" class="text-[oklch(0.2_0.01_225)]" x-show="Number({{ $value }}) === {{ $c }}" />
        </button>
    @endforeach
</div>
