@props(['icon' => 'inbox', 'title', 'text' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center text-center gap-2 py-10 px-6']) }}>
    <span class="grid place-items-center size-10 rounded-lg bg-raised text-fg-3"><x-icon :name="$icon" :size="20" /></span>
    <p class="font-semibold text-fg">{{ $title }}</p>
    @if($text)<p class="max-w-sm text-fg-3 text-[13px]">{{ $text }}</p>@endif
    @isset($slot)<div class="mt-2">{{ $slot }}</div>@endisset
</div>
