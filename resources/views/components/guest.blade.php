@props(['title' => 'Kairo', 'footer' => null])
@php $mockup = request()->is('mockup*'); @endphp
{{-- Khung một cột giữa cho đăng nhập, đăng ký, quên mật khẩu: dùng chung cho mockup (app.js) và trang thật (kairo.js). --}}
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    @vite(['resources/css/app.css', $mockup ? 'resources/js/app.js' : 'resources/js/kairo.js'])
</head>
<body class="min-h-full bg-bg text-fg">
<div class="min-h-screen flex flex-col px-6 py-6 sm:px-10">
    <a href="{{ url($mockup ? '/mockup' : '/') }}" class="flex items-center gap-2.5 self-start">
        <svg width="26" height="26" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
        <span class="font-bold tracking-tight text-lg">{{ config('app.name', 'Kairo') }}</span>
    </a>
    <main class="flex-1 flex flex-col justify-center w-full max-w-[460px] mx-auto py-10">
        {{ $slot }}
    </main>
    @if ($footer)
        <footer class="flex justify-center gap-5 text-[12px] text-fg-3">{{ $footer }}</footer>
    @endif
</div>
</body>
</html>
