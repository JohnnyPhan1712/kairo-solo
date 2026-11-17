{{-- Đợt 14: Page được chia sẻ qua chỗ gắn (việc, Documents dự án), chỉ đọc. Người sửa được đi thẳng về chỗ soạn
     (DocumentController::viewPage). Nội dung vẽ bằng editor của Page ở chế độ chỉ đọc (editor.js, readOnly). --}}
<x-app-shell :title="$page['title'] ?: 'Untitled page'">
    <div class="mx-auto w-full max-w-[848px] px-6 pb-24" x-data="{ p: @js($page) }">
        <div class="flex items-center gap-2 pt-8 text-[12px] text-fg-3">
            <x-icon name="eye" :size="14" />Read only. Shared with you through an attachment. Owner: {{ $owner }}
        </div>
        <h1 class="mt-3 flex items-center gap-3 text-[28px] font-bold leading-tight"><x-icon :name="$page['icon']" :size="26" class="text-fg-3" />{{ $page['title'] ?: 'Untitled page' }}</h1>
        <div x-data="editor(p, { field: 'content', readOnly: true, label: 'Page text', placeholder: '' })">
            <div data-editor-mount x-ignore class="rte rte-page mt-6 border-t border-line pt-6 text-[15px]"></div>
        </div>
    </div>
</x-app-shell>
