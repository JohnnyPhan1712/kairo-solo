{{-- Ô xem trước của New project (BR04.14): khung xương của tab đang chọn (`shown`), tên, màu, tab của dự án --}}
@php
    $bar = 'rounded-full bg-line-strong/70';
    $c = ['var(--r8)', 'var(--r3)', 'var(--r12)', 'var(--r5)', 'var(--r10)'];
@endphp
<div class="min-w-0 flex-1 self-stretch overflow-hidden rounded-xl border border-line bg-panel max-lg:hidden" aria-hidden="true">
    <div class="flex items-center gap-5 border-b border-line px-6 pt-5"><span class="mb-4 size-9 shrink-0 rounded-lg" :class="'route-' + color" style="background: var(--ink)"></span>
        <div class="min-w-0 flex-1"><p class="h-5 truncate text-[15px] font-semibold" x-text="name"></p>
            <div class="mt-2 flex gap-4 overflow-hidden text-[12px] font-semibold text-fg-2"><template x-for="(t, i) in tabs" :key="i"><span class="shrink-0 border-b-2 pb-2" :class="t === types[shown].label ? 'border-accent text-accent-text' : 'border-transparent'" x-text="t"></span></template></div></div>
    </div>
    <div class="min-h-[480px] p-6">
        <div x-show="shown === 'list'">
            @foreach ([[180, 120, 200], [180], [180, 220, 120, 160]] as $g => $rows)
                <div class="mb-6"><span class="{{ $bar }} mb-3 block h-2.5 w-20"></span>
                    @foreach ($rows as $i => $w)
                        <div class="grid h-10 grid-cols-[minmax(0,1fr)_4rem_7rem_7rem_7rem] items-center border-t border-line last:border-b"><span class="flex items-center gap-3"><x-icon name="circle-check" :size="16" class="{{ $g === 2 ? 'text-ok' : 'text-fg-3' }}" /><span class="{{ $bar }} h-2" style="width: {{ $w }}px"></span></span><span class="mx-auto size-6 rounded-full bg-line-strong"></span><span class="{{ $bar }} ml-4 h-2 w-12"></span><span class="ml-3 h-3.5 w-15 rounded" style="background: {{ $c[($g + $i) % 3] }}"></span>@if ($i % 2 === 0)<span class="ml-3 h-3.5 w-15 rounded" style="background: {{ $c[3 + $g % 2] }}"></span>@endif</div>
                    @endforeach
                </div>
            @endforeach
        </div>
        <div x-show="shown === 'board'" class="grid grid-cols-3 gap-4">
            @foreach ([3, 2, 3] as $g => $n)<div><span class="{{ $bar }} mb-3 block h-2.5 w-20"></span>@foreach (range(1, $n) as $i)<div class="mb-3 rounded-lg border border-line bg-bg p-3"><span class="{{ $bar }} block h-2 w-3/4"></span><span class="mt-3 block h-3 w-14 rounded" style="background: {{ $c[($g + $i) % 5] }}"></span><span class="mt-3 flex items-center gap-2"><span class="size-5 rounded-full bg-line-strong"></span><span class="{{ $bar }} h-2 w-12"></span></span></div>@endforeach</div>@endforeach
        </div>
        <div x-show="['timeline', 'workload'].includes(shown)">
            <div class="grid grid-cols-4 border-b border-line pb-3">@foreach (range(1, 4) as $i)<span class="{{ $bar }} h-2 w-16"></span>@endforeach</div>
            <div class="relative grid h-96 grid-cols-4 divide-x divide-line border-b border-line"><span></span><span></span><span></span><span></span>
                <div x-show="shown === 'timeline'">@foreach ([[2, 24, 10], [20, 28, 24], [44, 40, 38], [58, 22, 52], [70, 26, 66]] as $i => [$x, $w, $y])<span class="absolute h-5 rounded" style="left: {{ $x }}%; width: {{ $w }}%; top: {{ $y }}%; background: {{ $c[$i] }}"></span>@endforeach</div>
                <div x-show="shown === 'workload'">@foreach ([8, 40, 72] as $i => $y)<span class="absolute inset-x-0 block h-16" style="top: {{ $y }}%"><span class="absolute inset-0 bg-accent/35" style="clip-path: polygon(0 100%, 6% {{ 60 - $i * 15 }}%, 30% {{ 60 - $i * 15 }}%, 36% 25%, 62% 25%, 68% {{ 70 - $i * 10 }}%, 94% {{ 70 - $i * 10 }}%, 100% 100%)"></span></span>@endforeach</div>
            </div>
        </div>
        <div x-show="shown === 'calendar'" class="grid grid-cols-7 border-t border-l border-line">@foreach (range(0, 34) as $i)<div class="h-20 border-r border-b border-line p-1.5"><span class="{{ $bar }} block h-1.5 w-4"></span>@if (in_array($i, [2, 8, 9, 15, 17, 23, 29], true))<span class="mt-2 block h-3.5 rounded" style="background: {{ $c[$i % 5] }}"></span>@endif</div>@endforeach</div>
        <div x-show="shown === 'dashboard'">
            <div class="grid grid-cols-4 gap-4">@foreach (range(1, 4) as $i)<div class="rounded-lg border border-line bg-bg p-4"><span class="{{ $bar }} block h-2 w-16"></span><span class="mt-3 block h-5 w-8 rounded bg-line-strong"></span></div>@endforeach</div>
            <div class="mt-4 grid grid-cols-2 gap-4"><div class="flex h-64 items-end gap-4 rounded-lg border border-line bg-bg p-5">@foreach ([40, 75, 55, 90, 30] as $i => $h)<span class="flex-1 rounded-t" style="height: {{ $h }}%; background: {{ $c[$i] }}"></span>@endforeach</div><div class="grid h-64 place-items-center rounded-lg border border-line bg-bg"><span class="size-36 rounded-full" style="background: conic-gradient({{ $c[2] }} 0 45%, {{ $c[1] }} 0 75%, {{ $c[4] }} 0); mask: radial-gradient(closest-side, transparent 60%, #000 61%)"></span></div></div>
        </div>
        <div x-show="!['list', 'board', 'timeline', 'workload', 'calendar', 'dashboard'].includes(shown)" class="mx-auto max-w-xl pt-2">
            @foreach ([[20], [90, 96, 92, 55], [24], [92, 88], [18], [96, 90, 60]] as $g => $ws)<div class="mb-7">@foreach ($ws as $w)<span class="{{ $bar }} mb-3 block {{ count($ws) === 1 ? 'h-3' : 'h-2' }}" style="width: {{ $w }}%"></span>@endforeach</div>@endforeach
        </div>
    </div>
</div>
