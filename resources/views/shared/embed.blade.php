{{-- EMBED (Đợt 19, như tab Embed của Asana): một link từ nguồn cho phép, nhúng trong khung phủ kín tab. Chưa có link thì
     hiện lưới nguồn; bấm một nguồn hoặc Options mở panel phải (View name, Embed link, Save, Delete embed link). Chỉ ở dự án;
     ai lưu được tab (canSave) mới sửa. Link nhúng do máy chủ đổi (App\Support\Embed). Sits inside taskView. --}}
<template x-if="type === 'embed'">
    <div class="flex min-h-0 flex-1">
        <div class="flex min-w-0 flex-1 flex-col">
            <div x-show="cfg.src && !embedErr" class="flex h-12 shrink-0 items-center justify-end gap-1 border-b border-line px-6" role="toolbar" aria-label="Embed tools">
                <a class="btn btn-quiet btn-sm" :href="cfg.url" target="_blank" rel="noopener noreferrer"><x-icon name="external-link" :size="15" />View source</a>
                <button type="button" x-show="canSave" class="btn btn-quiet btn-sm" @click="openEmbed()"><x-icon name="settings" :size="15" />Options</button>
            </div>
            <template x-if="cfg.src && !embedErr">
                <iframe :src="cfg.src" :title="active.name" class="min-h-0 w-full flex-1 border-0 bg-bg" allowfullscreen loading="lazy"
                        sandbox="allow-scripts allow-same-origin allow-popups allow-forms allow-presentation" referrerpolicy="strict-origin-when-cross-origin"></iframe>
            </template>

            <x-empty x-show="embedErr" icon="triangle-alert" title="That link doesn't seem to be working" class="m-auto"
                     text="Try editing the embed link. Kairo embeds YouTube, Vimeo, Google Docs, Sheets and Slides, Figma, Canva, Loom and tldraw." />

            <div x-show="!cfg.src && !embedErr" class="m-auto w-full max-w-[760px] px-6 py-10">
                <h2 class="text-[15px] font-semibold">Add an embed</h2>
                <p class="mt-1 text-[13px] text-fg-3" x-text="canSave ? 'Add external content to see it right here, without leaving the project.' : 'No embed yet. Owners and editors of the project can add one.'"></p>
                <div class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-3">
                    <template x-for="s in embedSources" :key="s[0]">
                        <button type="button" class="flex items-center gap-3 rounded-lg border border-line bg-panel p-3 text-left hover:border-line-strong hover:bg-hover disabled:pointer-events-none disabled:opacity-60" :disabled="!canSave" @click="openEmbed()">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-md bg-raised text-accent-text"><x-icon-js expr="s[2]" :size="18" /></span>
                            <span class="min-w-0"><span class="block text-[13px] font-semibold" x-text="s[0]"></span><span class="block text-[12px] text-fg-3" x-text="s[1]"></span></span>
                        </button>
                    </template>
                </div>
            </div>
        </div>

        <aside x-show="embedEdit" x-cloak class="flex w-[360px] shrink-0 flex-col border-l border-line bg-panel" aria-label="Embed options" @keydown.escape.stop="embedEdit = false">
            <div class="flex h-12 shrink-0 items-center justify-between border-b border-line px-5">
                <h2 class="text-[15px] font-semibold">Embed</h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="embedEdit = false" aria-label="Close embed options"><x-icon name="x" :size="16" /></button>
            </div>
            <form class="flex flex-col gap-4 p-5" @submit.prevent="saveEmbed()">
                <label class="flex flex-col gap-1.5 text-[12px] text-fg-3">View name
                    <input class="input" x-model="embedDraft.name" maxlength="255" required>
                </label>
                <label class="flex flex-col gap-1.5 text-[12px] text-fg-3">Embed link
                    <input class="input" type="url" x-model="embedDraft.url" maxlength="2048" placeholder="https://www.youtube.com/watch?v=…" data-embed-url>
                </label>
                <p x-show="embedErr" class="text-[12px] text-danger" x-text="embedErr" role="alert"></p>
                <div class="flex justify-end"><x-btn type="submit" variant="primary" size="sm" x-bind:disabled="embedBusy">Save</x-btn></div>
            </form>
            <p class="mx-5 mt-auto mb-4 flex gap-2 rounded-md bg-raised p-3 text-[12px] text-fg-3"><x-icon name="info" :size="14" class="mt-0.5" />Supported: YouTube, Vimeo, Google Docs, Sheets and Slides (shared with the viewers), Figma, Canva, Loom, tldraw (anyone with an editor link can draw).</p>
            <div class="flex justify-end border-t border-line px-5 py-3">
                <x-btn size="sm" class="text-danger" x-bind:disabled="!cfg.url" @click="deleteEmbed()">Delete embed link</x-btn>
            </div>
        </aside>
    </div>
</template>
