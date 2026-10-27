{{-- Actions of one item in Documents (`x`): a page can be pinned to the tabs or deleted; a file or link of this place or of a
     task can be removed (a file in a page goes when it is taken out of the page's text). Sits inside taskView. --}}
<template x-if="x.page">
    <x-popover align="right" panel-class="w-56 p-1">
        <x-slot:trigger>
            <button type="button" class="btn btn-quiet btn-icon btn-sm bg-panel/90" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Actions for ' + x.name" title="More actions"><x-icon name="ellipsis" :size="15" /></button>
        </x-slot:trigger>
        <div x-data="{ sure: false }" role="menu" :aria-label="x.name">
            <button type="button" x-show="!sure" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); pinPage(x.page)">
                <x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab(x.page) ? 'Open its tab' : 'Pin to tab'"></span>
            </button>
            <button type="button" x-show="!sure" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-danger hover:bg-hover" @click="sure = true"><x-icon name="trash-2" :size="15" />Delete page</button>
            <div x-show="sure" class="flex flex-col gap-2 p-2 text-[13px]">
                <p class="text-fg-2">Delete this page? Its tab and its files go too.</p>
                <div class="flex justify-end gap-2"><x-btn size="sm" @click="sure = false">Cancel</x-btn><x-btn size="sm" variant="danger" @click="close(); deletePage(x.page)">Delete</x-btn></div>
            </div>
        </div>
    </x-popover>
</template>
<template x-if="!x.page && x.src !== 'page'">
    <button type="button" class="btn btn-quiet btn-icon btn-sm bg-panel/90" @click="removeFile(x)" :aria-label="'Remove ' + x.name" title="Remove"><x-icon name="trash-2" :size="14" /></button>
</template>
