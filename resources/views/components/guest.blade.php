@props(['title' => 'Kairo', 'footer' => null])
@php $mockup = request()->is('mockup*'); @endphp
{{-- Khung cho đăng nhập, đăng ký, quên mật khẩu, lời mời, trang lỗi: dùng chung cho mockup (app.js) và trang thật (kairo.js).
     Đợt 26 như màn đăng nhập của Atlassian: một thẻ giữa trang (logo, tiêu đề nhỏ căn giữa, form, liên kết, chân thẻ); màu Kairo. --}}
<!DOCTYPE html>
<html lang="en" data-theme="dark" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} · {{ config('app.name', 'Kairo') }}</title>
    @vite(['resources/css/app.css', $mockup ? 'resources/js/app.js' : 'resources/js/kairo.js'])
</head>
<body class="min-h-full bg-bg text-fg">
<div class="min-h-screen flex items-center justify-center px-4 py-10">
    <main class="w-full max-w-[400px] rounded-lg border border-line bg-panel px-6 pt-9 pb-5 shadow-[0_24px_60px_-24px_oklch(0_0_0/0.7)] sm:px-10">
        <a href="{{ url($mockup ? '/mockup' : '/') }}" class="flex items-center justify-center gap-2.5">
            <svg width="32" height="32" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="var(--r1)"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="var(--accent)"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="var(--r4)"/></svg>
            <span class="text-[26px] font-bold tracking-tight">{{ config('app.name', 'Kairo') }}</span>
        </a>
        <div class="mt-6">{{ $slot }}</div>
        @if ($footer)
            <p class="mt-6 flex flex-wrap items-center justify-center gap-x-2 gap-y-1 text-[13px] text-fg-3">{{ $footer }}</p>
        @endif
        <div class="mt-6 flex items-center justify-center gap-1.5 border-t border-line pt-4 text-[13px] font-semibold text-fg-3">
            <svg width="16" height="16" viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="3" width="13" height="5" rx="1.5" fill="currentColor"/><rect x="2" y="10" width="20" height="5" rx="1.5" fill="currentColor"/><rect x="8" y="17" width="14" height="4" rx="1.5" fill="currentColor"/></svg>
            {{ config('app.name', 'Kairo') }}
        </div>
    </main>
</div>
</body>
</html>
