@props(['title' => 'Kairo'])
@php $mockup = request()->is('mockup*'); @endphp
{{-- Khung trang đăng nhập, đăng ký: dùng chung cho mockup (app.js) và trang thật (kairo.js). --}}
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    @vite(['resources/css/app.css', $mockup ? 'resources/js/app.js' : 'resources/js/kairo.js'])
</head>
<body class="min-h-full bg-bg text-fg">
<div class="min-h-screen grid grid-cols-[minmax(420px,520px)_1fr]">
    <main class="flex flex-col justify-center px-14 py-12 bg-rail border-r border-line">
        <a href="{{ url($mockup ? '/mockup' : '/') }}" class="flex items-center gap-2.5 mb-10">
            <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
            <span class="font-bold tracking-tight text-lg">{{ config('app.name', 'Kairo') }}</span>
        </a>
        {{ $slot }}
    </main>
    <aside class="hidden lg:flex items-center justify-center p-12" aria-hidden="true">
        <div class="w-full max-w-[560px] rounded-xl border border-line bg-panel p-5 shadow-[0_18px_40px_-18px_oklch(0_0_0/0.6)]">
            <p class="text-fg-3 text-[12px] mb-3">Monday, Oct 19</p>
            <div class="relative h-[300px]">
                @foreach ([['08:00', 'Database Systems', 'DBS', 4, 0, 70, true], ['10:30', 'Write chapter 2 draft', 'WDG', 1, 84, 70, false], ['13:00', 'Software Engineering lab', 'SWE', 4, 168, 70, true], ['15:30', 'Review database design', 'DBL', 6, 252, 48, false]] as [$t, $n, $c, $r, $top, $h, $busy])
                    <div class="absolute left-12 right-0 rounded-md px-2.5 py-1.5 text-[12px] {{ $busy ? 'busy-hatch' : '' }}" style="top: {{ $top }}px; height: {{ $h }}px; {{ $busy ? '' : 'background: color-mix(in oklch, var(--ink) 25%, var(--panel)); box-shadow: inset 0 0 0 1px color-mix(in oklch, var(--ink) 60%, transparent)' }}" data-route="{{ $r }}">
                        <div class="flex items-center gap-1.5"><x-chip :code="$c" /><span class="font-semibold truncate">{{ $n }}</span></div>
                    </div>
                    <span class="absolute left-0 text-[11px] text-fg-3 num" style="top: {{ $top }}px">{{ $t }}</span>
                @endforeach
            </div>
        </div>
    </aside>
</div>
</body>
</html>
