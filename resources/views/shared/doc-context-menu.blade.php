{{-- 2026-12-05: menu chuột phải cho tài liệu ở Documents (List & Cards).
     Chuột phải vào mục đang thuộc nhóm chọn nhiều (>= 2) thì giữ nhóm và mở menu gọn (Move to, Copy links, Delete);
     chuột phải mục đơn thì mở đủ thao tác theo loại (Page / tệp-link / tệp nhúng trong Page) và quyền. --}}
@php
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<template x-if="docMenu">
    <div role="menu" :aria-label="docMenu.multi ? 'Actions for selected documents' : 'Actions for ' + docMenu.item.name"
         class="fixed z-50 w-56 rounded-lg border border-line-strong bg-raised p-1 text-[13px] text-fg shadow-[0_18px_40px_-10px_var(--shade)]"
         :style="'left:' + docMenu.x + 'px; top:' + docMenu.y + 'px'"
         x-init="$nextTick(() => { fitDocMenu($el); $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
         x-effect="docMenu && $nextTick(() => { fitDocMenu($el); !$el.contains(document.activeElement) && $el.querySelector('a, button')?.focus({ preventScroll: true }) })"
         @click.outside="docMenu = null"
         @keydown.escape.window.stop="docMenu?.sure ? (docMenu.sure = false) : (docMenu = null)"
         @scroll.window.capture="docMenu && Date.now() - (docMenu.at || 0) > 150 && !$el.contains($event.target) && (docMenu = null)"
         @mouseleave="docMenu && (docMenu.mv = false)">

        {{-- Nhiều mục đang chọn (>= 2): giữ nguyên nhóm chọn như Asana --}}
        <template x-if="docMenu.multi">
            <div>
                <div x-show="!docMenu.sure">
                    <div x-show="bulkDocMoveTargets.length" class="relative" @pointerenter="$event.pointerType === 'mouse' && (docMenu.mv = true)">
                        <button type="button" role="menuitem" class="{{ $row }}" @click="docMenu.mv = $event.pointerType === 'mouse' ? true : !docMenu.mv" :aria-expanded="docMenu.mv" aria-haspopup="menu">
                            <x-icon name="folder-input" :size="15" class="text-fg-3" />Move to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                        </button>
                        <div x-show="docMenu.mv" x-cloak x-fit-sub class="absolute top-0 max-h-72 w-56 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="docMenu.toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Move to">
                            <template x-for="t in bulkDocMoveTargets" :key="t.to">
                                <button type="button" role="menuitem" class="{{ $row }}" @click="docMenu = null; bulkDocMove(t.to)">
                                    <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                                    <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                                    <span class="truncate" x-text="t.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="docMenu = null; bulkDocCopyLinks()">
                        <x-icon name="link" :size="15" class="text-fg-3" />Copy links
                    </button>
                    <div x-show="docDeletable.length" class="my-1 border-t border-line" role="separator"></div>
                    <button type="button" role="menuitem" x-show="docDeletable.length" class="{{ $row }} text-danger" @mouseenter="docMenu.mv = false"
                            @click="docDeletablePages.length ? (docMenu.sure = true, $nextTick(() => $refs.ctxDelCancel?.focus())) : (docMenu = null, bulkDocDelete())">
                        <x-icon name="trash-2" :size="15" /><span x-text="'Delete ' + docDeletable.length + (docDeletable.length === 1 ? ' item' : ' items')"></span>
                    </button>
                </div>
                <div x-show="docMenu.sure" x-cloak class="flex flex-col gap-2 p-2 text-[13px]">
                    <p class="text-fg-2" x-text="docDeletePrompt"></p>
                    <div class="flex justify-end gap-2"><x-btn size="sm" x-ref="ctxDelCancel" @click="docMenu.sure = false">Cancel</x-btn><x-btn size="sm" variant="danger" @click="docMenu = null; bulkDocDelete()">Delete</x-btn></div>
                </div>
            </div>
        </template>

        {{-- Một mục: Page --}}
        <template x-if="!docMenu.multi && docMenu.item.page">
            <div>
                <div x-show="!docMenu.sure">
                    <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const it = docMenu.item; docMenu = null; openDoc(it)">
                        <x-icon name="file-text" :size="15" class="text-fg-3" />Open page
                    </button>
                    <a role="menuitem" class="{{ $row }}" :href="fileHref(docMenu.item)" target="_blank" rel="noopener noreferrer" @mouseenter="docMenu.mv = false" @click="docMenu = null">
                        <x-icon name="external-link" :size="15" class="text-fg-3" />Open in new tab
                    </a>
                    <div class="my-1 border-t border-line" role="separator"></div>
                    <button type="button" role="menuitem" x-show="$store.tasks.canDoc(docMenu.item.project)" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const p = docMenu.item.page; docMenu = null; openPageDlg('attach', p)">
                        <x-icon name="paperclip" :size="15" class="text-fg-3" />Attach to
                    </button>
                    <button type="button" role="menuitem" x-show="$store.tasks.canDoc(docMenu.item.project)" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const p = docMenu.item.page; docMenu = null; openPageDlg('dup', p)">
                        <x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate page
                    </button>
                    <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const p = docMenu.item.page; docMenu = null; copyPageLink(p)">
                        <x-icon name="link" :size="15" class="text-fg-3" />Copy link
                    </button>
                    <div x-show="$store.tasks.canDoc(docMenu.item.project) && pageMoveTargets(docMenu.item.page).length" class="relative" @pointerenter="$event.pointerType === 'mouse' && (docMenu.mv = true)">
                        <button type="button" role="menuitem" class="{{ $row }}" @click="docMenu.mv = $event.pointerType === 'mouse' ? true : !docMenu.mv" :aria-expanded="docMenu.mv" aria-haspopup="menu">
                            <x-icon name="folder-input" :size="15" class="text-fg-3" />Move to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                        </button>
                        <div x-show="docMenu.mv" x-cloak x-fit-sub class="absolute top-0 max-h-72 w-56 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="docMenu.toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Move to">
                            <template x-for="t in pageMoveTargets(docMenu.item.page)" :key="t.to">
                                <button type="button" role="menuitem" class="{{ $row }}" @click="const p = docMenu.item.page; docMenu = null; movePage(p, t.to)">
                                    <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                                    <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                                    <span class="truncate" x-text="t.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                    <div x-show="$store.tasks.canDoc(docMenu.item.project) || pinnedTab(docMenu.item.page)" class="my-1 border-t border-line" role="separator"></div>
                    <button type="button" role="menuitem" x-show="$store.tasks.canDoc(docMenu.item.project) || pinnedTab(docMenu.item.page)" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const p = docMenu.item.page; docMenu = null; pinPage(p)">
                        <x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab(docMenu.item.page) ? 'Go to tab' : 'Pin to tab'"></span>
                    </button>
                    <button type="button" role="menuitem" x-show="$store.tasks.canDoc(docMenu.item.project)" class="{{ $row }} text-danger" @mouseenter="docMenu.mv = false" @click="docMenu.sure = true; $nextTick(() => $refs.ctxPageDelCancel?.focus())">
                        <x-icon name="trash-2" :size="15" />Delete page
                    </button>
                </div>
                <div x-show="docMenu.sure" x-cloak class="flex flex-col gap-2 p-2 text-[13px]">
                    <p class="text-fg-2" x-text="'Delete this page' + ({ 0: '?', 1: ' and the file in it?' }[$store.tasks.pageFiles(docMenu.item.page).length] || ' and the ' + $store.tasks.pageFiles(docMenu.item.page).length + ' files in it?') + ' Its tab goes too.'"></p>
                    <div class="flex justify-end gap-2"><x-btn size="sm" x-ref="ctxPageDelCancel" @click="docMenu.sure = false">Cancel</x-btn><x-btn size="sm" variant="danger" @click="const p = docMenu.item.page; docMenu = null; deletePage(p)">Delete</x-btn></div>
                </div>
            </div>
        </template>

        {{-- Một mục: Tệp hoặc Link (kể cả tệp nhúng trong Page) --}}
        <template x-if="!docMenu.multi && !docMenu.item.page">
            <div>
                <a role="menuitem" class="{{ $row }}" :href="fileHref(docMenu.item)" target="_blank" rel="noopener noreferrer" @mouseenter="docMenu.mv = false" @click="docMenu = null">
                    <x-icon name="external-link" :size="15" class="text-fg-3" />Open in new tab
                </a>
                <button type="button" role="menuitem" x-show="docMenu.item.src === 'page' && docMenu.item.of" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const it = docMenu.item; docMenu = null; openFrom(it)">
                    <x-icon name="file-text" :size="15" class="text-fg-3" />Open page
                </button>
                <button type="button" role="menuitem" x-show="docMenu.item.src !== 'page' && $store.tasks.canDoc(docMenu.item.project)" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const it = docMenu.item; docMenu = null; startDocRename(it)">
                    <x-icon name="pencil" :size="15" class="text-fg-3" />Rename
                </button>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="docMenu.mv = false" @click="const it = docMenu.item; docMenu = null; copyFileLink(it)">
                    <x-icon name="link" :size="15" class="text-fg-3" />Copy link
                </button>
                <div x-show="docMenu.item.src !== 'page' && $store.tasks.canDoc(docMenu.item.project) && moveTargets(docMenu.item).length" class="relative" @pointerenter="$event.pointerType === 'mouse' && (docMenu.mv = true)">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="docMenu.mv = $event.pointerType === 'mouse' ? true : !docMenu.mv" :aria-expanded="docMenu.mv" aria-haspopup="menu">
                        <x-icon name="folder-input" :size="15" class="text-fg-3" />Move to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" />
                    </button>
                    <div x-show="docMenu.mv" x-cloak x-fit-sub class="absolute top-0 max-h-72 w-56 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="docMenu.toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Move to">
                        <template x-for="t in moveTargets(docMenu.item)" :key="t.to">
                            <button type="button" role="menuitem" class="{{ $row }}" @click="const it = docMenu.item; docMenu = null; moveFile(it, t.to)">
                                <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                                <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                                <span class="truncate" x-text="t.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <div x-show="docMenu.item.src !== 'page' && $store.tasks.canDoc(docMenu.item.project)" class="my-1 border-t border-line" role="separator"></div>
                <button type="button" role="menuitem" x-show="docMenu.item.src !== 'page' && $store.tasks.canDoc(docMenu.item.project)" class="{{ $row }} text-danger" @mouseenter="docMenu.mv = false" @click="const it = docMenu.item; docMenu = null; removeFile(it)">
                    <x-icon name="trash-2" :size="15" />Remove
                </button>
            </div>
        </template>
    </div>
</template>
