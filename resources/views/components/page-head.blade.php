@props(['title', 'sub' => null])
<div {{ $attributes->merge(['class' => 'flex items-end justify-between gap-4 px-6 pt-5 pb-4']) }}>
    <div class="min-w-0">
        <h1 class="text-xl font-semibold tracking-tight text-fg leading-tight">{{ $title }}</h1>
        @if($sub)<p class="mt-1 text-fg-3 text-[13px]">{{ $sub }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex items-center gap-2 shrink-0">{{ $actions }}</div>
    @endisset
</div>
