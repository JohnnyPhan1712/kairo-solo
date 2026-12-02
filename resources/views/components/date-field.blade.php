@props(['name' => null, 'value' => null, 'min' => null, 'max' => null, 'placeholder' => 'Pick a date', 'label' => null, 'readonly' => 'false', 'size' => 'h-9'])
{{-- 2026-12-02: ô chọn một ngày (không giờ) dùng bộ chọn ngày của Kairo thay ô date của trình duyệt (hiện dd/mm/yyyy, lịch
     theo ngôn ngữ máy). Giá trị 'YYYY-MM-DD' | ''. Gắn bằng x-model, hoặc `value` (biểu thức Alpine) + @change đọc
     $event.target.value: chọn xong thì đóng bảng; ô ẩn phát change chỉ khi người dùng chọn (không khi giá trị đổi từ ngoài),
     change của các ô gõ trong bảng dừng ở bảng (date-picker). `name`: gửi theo form GET.
     `min`, `max`, `readonly`, `label` (aria-label): biểu thức Alpine. --}}
@php
    // giá trị không phải ngày (vd. ?from=abc trên URL) thành rỗng
    $attributes = $attributes->merge(['class' => 'inline-block'] + ($value ? ['x-effect' => "value = ((v) => /^\\d{4}-\\d\\d-\\d\\d$/.test(v) ? v : '')(({$value}) || '')"] : []));
@endphp
<x-date-picker :time="false" :max="$max" :min="$min" :placeholder="$placeholder" {{ $attributes }}>
    <x-slot:trigger>
        <button type="button" class="input {{ $size }} flex w-full items-center gap-2 text-left num" @click="!({{ $readonly }}) && toggle()" :aria-expanded="open" aria-haspopup="dialog"
                :aria-disabled="{{ $readonly }}" @if ($label) :aria-label="({{ $label }}) + (value ? ', ' + label : '')" @endif>
            <x-icon name="calendar" :size="14" class="shrink-0 text-fg-3" />
            <span class="min-w-0 flex-1 truncate" :class="!value && 'text-fg-3'" x-text="label || @js($placeholder)"></span>
        </button>
        <input type="hidden" @if ($name) name="{{ $name }}" @endif :value="value"
               x-init="$watch('value', (v) => v === picked ? ((picked = undefined), v && (open = false), $nextTick(() => $el.dispatchEvent(new Event('change', { bubbles: true })))) : (picked = undefined))">
    </x-slot:trigger>
</x-date-picker>
