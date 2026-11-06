{{-- Trang lỗi dùng chung (mockup "errors" đã duyệt): khung guest một cột, không cần session hay CSDL nên vẫn hiện được khi lỗi 500.
     Không bao giờ in chi tiết kỹ thuật; chế độ APP_DEBUG=true vẫn hiện trang lỗi của Laravel như cũ. --}}
@props(['code', 'title', 'text', 'cta', 'href', 'icon'])
<x-guest :title="$title">
    <div class="flex flex-col items-start gap-3" role="alert">
        <span class="grid place-items-center size-10 rounded-lg bg-raised text-fg-2"><x-icon :name="$icon" :size="20" /></span>
        <p class="text-[12px] font-bold tracking-wider text-fg-3 num">ERROR {{ $code }}</p>
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        <p class="text-fg-2 text-[14px] max-w-[46ch]">{{ $text }}</p>
        @if ($cta)
            <x-btn variant="primary" class="mt-2" :href="$href">{{ $cta }}</x-btn>
        @endif
    </div>
</x-guest>
