{{-- Ô Category của một tài liệu `x` trong Documents (Đợt 19), như ô single-select của List (components/field-value):
     chọn option của nơi chứa tài liệu, Enter ở "Add an option..." tạo option mới rồi chọn, Clear bỏ phân loại.
     Ai không sửa được tài liệu (Chỉ xem) chỉ thấy giá trị. Sits inside taskView. --}}
@php $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover'; @endphp
<template x-if="!$store.tasks.canDoc(x.project)">
    <span class="px-1.5"><span x-show="catOf(x)" class="opt" :data-route="(catOf(x) || {}).color" x-text="catName(x)"></span></span>
</template>
<template x-if="$store.tasks.canDoc(x.project)">
    <x-popover class="w-full min-w-0" panel-class="w-60 p-1">
        <x-slot:trigger>
            <button type="button" class="group/cell flex h-8 w-full min-w-0 items-center gap-1 overflow-hidden rounded px-1.5 text-left hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="'Category of ' + x.name">
                <span x-show="catOf(x)" class="opt" :data-route="(catOf(x) || {}).color" x-text="catName(x)"></span>
                <x-icon name="chevron-down" :size="14" class="ml-auto shrink-0 text-fg-3 opacity-0 group-hover/cell:opacity-100 group-focus-visible/cell:opacity-100" />
            </button>
        </x-slot:trigger>
        <div x-data="{ q: '', get text() { return this.q.trim() }, get low() { return this.text.toLowerCase() } }" x-effect="open ? $nextTick(() => $refs.add.focus()) : (q = '')">
            <input x-ref="add" x-model="q" class="input mb-1 h-8" placeholder="Add an option..." aria-label="Add an option" maxlength="60" autocomplete="off"
                   @keydown.enter.prevent.stop="text && (addCat(x, text), q = '', close())">
            <ul role="listbox" aria-label="Category">
                <template x-for="o in $store.tasks.docCats(x.project)" :key="o.id">
                    <li x-show="o.name.toLowerCase().includes(low)"><button type="button" role="option" :aria-selected="x.a.category === o.id" class="{{ $item }}" @click="setCat(x, o.id); close()">
                        <span class="opt" :data-route="o.color" x-text="o.name"></span><span class="ml-auto text-accent" x-show="x.a.category === o.id"><x-icon name="check" :size="14" /></span></button></li>
                </template>
                <li x-show="text && !$store.tasks.docCats(x.project).some((o) => o.name.toLowerCase() === low)"><button type="button" class="{{ $item }}" @click="addCat(x, text); q = ''; close()"><x-icon name="plus" :size="14" class="shrink-0 text-fg-3" /><span class="truncate">Create “<span x-text="text"></span>”</span></button></li>
                <li x-show="!$store.tasks.docCats(x.project).length && !text" class="px-2 py-1.5 text-[12px] text-fg-3">Type a name to add the first category.</li>
                <li x-show="catOf(x)" class="mt-1 border-t border-line pt-1"><button type="button" class="{{ $item }} text-fg-3" @click="setCat(x, ''); close()"><x-icon name="x" :size="14" />Clear</button></li>
            </ul>
        </div>
    </x-popover>
</template>
