{{-- Actions of one item in Documents (`x`): a page has the page menu (_page-menu); a file or link of this place or of a
     task can be removed (a file in a page goes when it is taken out of the page's text). Sits inside taskView. --}}
<template x-if="x.page">
    {{-- Đợt 23: cùng menu với đầu page (như thẻ Knowledge của Asana) --}}
    <div>@include('mockup._page-menu', ['p' => 'x.page'])</div>
</template>
<template x-if="!x.page && x.src !== 'page'">
    <button type="button" class="btn btn-quiet btn-icon btn-sm bg-panel/90" @click="removeFile(x)" :aria-label="'Remove ' + x.name" title="Remove"><x-icon name="trash-2" :size="14" /></button>
</template>
