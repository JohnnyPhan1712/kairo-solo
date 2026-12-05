{{-- Actions of one item in Documents (`x`): a page has the page menu (_page-menu); a file or link of this place or of a
     task has the menu ⋯ (2026-11-21: Rename, Move to › cho tệp nằm thẳng ở nơi chứa, Remove). A file in a page goes when it
     is taken out of the page's text. Sits inside taskView. $hover: lớp group-hover của thẻ/dòng (chỉ đặt lên nút trigger,
     không bọc cả popup để bảng xác nhận Delete không bị ẩn khi mất focus). --}}
@php
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $hover ??= '';
    $card ??= false;
@endphp
<template x-if="x.page">
    {{-- Đợt 23: cùng menu với đầu page (như thẻ Knowledge của Asana) --}}
    <div data-doc-actions>@include('shared.page-menu', ['p' => 'x.page', 'hover' => $hover, 'card' => $card])</div>
</template>
<template x-if="!x.page && x.src !== 'page'">
    <div data-doc-actions>
        <x-popover align="right" panel-class="w-52 p-1">
            <x-slot:trigger>
                <button type="button" class="btn btn-quiet btn-icon btn-sm transition-opacity {{ $card ? 'bg-panel/90' : '' }}"
                        :class="open ? 'opacity-100' : 'opacity-0 {{ $hover }} focus-visible:opacity-100 pointer-coarse:opacity-100'"
                        @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'More actions for ' + x.name" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
            </x-slot:trigger>
            {{-- toLeft: menu con mở sang trái nếu đủ chỗ (dòng List ở mép phải), không thì sang phải (thẻ Card sát sidebar) --}}
            <div x-data="{ sub: false, toLeft: true, openSub(v) { this.toLeft = this.$el.getBoundingClientRect().left > 240; this.sub = v } }" role="menu" :aria-label="'Actions for ' + x.name" @mouseleave="sub = false">
                <button type="button" role="menuitem" x-show="$store.tasks.canDoc(x.project)" class="{{ $row }}" @mouseenter="sub = false" @click="close(); startDocRename(x)"><x-icon name="pencil" :size="15" class="text-fg-3" />Rename</button>
                <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="sub = false" @click="close(); copyFileLink(x)"><x-icon name="link" :size="15" class="text-fg-3" />Copy link</button>
                <div x-show="$store.tasks.canDoc(x.project) && moveTargets(x).length" class="relative" @mouseenter="openSub(true)">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="openSub(!sub)" :aria-expanded="sub" aria-haspopup="menu"><x-icon name="folder-input" :size="15" class="text-fg-3" />Move to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                    <div x-show="sub" x-cloak x-fit-sub class="absolute top-0 max-h-72 w-56 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Move to">
                        <template x-for="t in moveTargets(x)" :key="t.to">
                            <button type="button" role="menuitem" class="{{ $row }}" @click="close(); moveFile(x, t.to)">
                                <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                                <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                                <span class="truncate" x-text="t.name"></span>
                            </button>
                        </template>
                    </div>
                </div>
                <div x-show="$store.tasks.canDoc(x.project)" class="my-1 border-t border-line" role="separator"></div>
                <button type="button" role="menuitem" x-show="$store.tasks.canDoc(x.project)" class="{{ $row }} text-danger" @mouseenter="sub = false" @click="close(); removeFile(x)"><x-icon name="trash-2" :size="15" />Remove</button>
            </div>
        </x-popover>
    </div>
</template>
