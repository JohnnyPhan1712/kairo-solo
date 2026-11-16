@props(['label', 'for' => null, 'hint' => null, 'error' => null, 'required' => false])
@php $for = $for ?? \Illuminate\Support\Str::slug($label); @endphp
<div {{ $attributes->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <label for="{{ $for }}" class="text-[13px] font-semibold text-fg-2">{{ $label }}@if ($required)<span class="text-danger" aria-hidden="true"> *</span>@endif</label>
    {{ $slot }}
    @if($error)
        <p class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" />{{ $error }}</p>
    @elseif($hint)
        <p class="text-[12px] text-fg-3">{{ $hint }}</p>
    @endif
</div>
