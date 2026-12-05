{{-- BR10.02: page đã đổi ở nơi khác trong lúc mình sửa (modules/page-conflict.js). Đóng hộp thì chữ vẫn ở editor, chưa lưu; thanh báo ở
     page mở lại hộp. --}}
<template x-data x-if="$store.pageConflict.p && $store.pageConflict.p.conflict">
    <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-start bg-black/55 pt-[12vh]" @click.self="$store.pageConflict.p = null" @keydown.escape.window.prevent="$store.pageConflict.p = null">
        <section role="alertdialog" aria-modal="true" aria-labelledby="conflict-title" aria-describedby="conflict-text" class="panel-slide mx-auto w-[560px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]"
                 x-data="{ get c() { return $store.pageConflict.p?.conflict || { page: {} } } }">
            <header class="flex h-14 items-center border-b border-line px-5">
                <h2 id="conflict-title" class="text-[15px] font-semibold">This page was changed elsewhere</h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="$store.pageConflict.p = null" aria-label="Decide later" title="Decide later"><x-icon name="x" :size="16" /></button>
            </header>
            <div class="flex flex-col gap-4 p-5">
                <p id="conflict-text" class="text-[13px] text-fg-2"><span x-text="c.by ? c.by + ' saved a newer version while you were editing.' : 'A newer version was saved from another tab or device.'"></span> Your text is still here, but it is not saved yet.</p>
                <div>
                    <h3 class="mb-1.5 text-[12px] font-semibold text-fg-2">The newer version</h3>
                    <div class="max-h-40 overflow-y-auto rounded-md border border-line bg-bg px-3 py-2 text-[13px]" tabindex="0" role="region" aria-label="The newer version">
                        <p class="font-semibold" x-text="c.page.title || 'Untitled page'"></p>
                        <p class="whitespace-pre-line text-fg-2" x-text="c.page.contentText || 'No text'"></p>
                    </div>
                </div>
                <div class="flex flex-col gap-2">
                    @foreach ([
                        ['copy', 'copy', 'Save my version as a new page', 'This page keeps the newer version. Nothing is lost.'],
                        ['overwrite', 'pencil', 'Overwrite with my version', 'The newer version stays in Version history.'],
                        ['take', 'download', 'Use the newer version', 'Your unsaved edits to this page are discarded.'],
                    ] as [$kind, $icon, $name, $hint])
                        <button type="button" class="flex items-start gap-3 rounded-md border border-line-strong px-3 py-2.5 text-left hover:bg-hover disabled:opacity-50" :disabled="$store.pageConflict.busy" @click="$store.pageConflict.choose('{{ $kind }}')" @if ($kind === 'copy') x-init="$nextTick(() => $el.focus())" @endif>
                            <x-icon :name="$icon" :size="16" class="mt-0.5 shrink-0 text-fg-3" />
                            <span><span class="block text-[13px] font-semibold">{{ $name }}</span><span class="block text-[12px] text-fg-3" @if ($kind === 'overwrite') x-text="c.by ? 'The newer version stays in Version history.' : 'Your text replaces the newer version.'" @endif>{{ $hint }}</span></span>
                        </button>
                    @endforeach
                </div>
            </div>
        </section>
    </div>
</template>
