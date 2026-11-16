@props(['pick'])
{{-- Đợt 24: bảng emoji (editor, ô bình luận). $pick là biểu thức Alpine chạy khi chọn, emoji ở biến `e`.
     Ô tìm theo từ khóa tiếng Anh; Enter chọn emoji đầu tiên khớp. --}}
<div x-data="{ eq: '' }" class="w-72">
    <input x-model="eq" class="input mb-2 h-8" placeholder="Search emoji" aria-label="Search emoji" autocomplete="off" x-init="$nextTick(() => $el.focus())"
           @keydown.enter.prevent="const f = $store.emoji.find(eq)[0]; if (f) { const e = f[0]; {{ $pick }} }">
    <div class="grid max-h-56 grid-cols-8 gap-0.5 overflow-y-auto" role="listbox" aria-label="Emoji">
        <template x-for="[e, k] in $store.emoji.find(eq)" :key="e">
            <button type="button" role="option" class="grid size-8 place-items-center rounded text-[18px] hover:bg-hover" :title="k.split(' ')[0]" :aria-label="k.split(' ')[0]" @mousedown.prevent @click="{{ $pick }}" x-text="e"></button>
        </template>
    </div>
    <p x-show="!$store.emoji.find(eq).length" class="px-1 py-2 text-[12px] text-fg-3">No emoji matches.</p>
</div>
