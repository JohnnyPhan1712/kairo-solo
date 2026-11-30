@props(['list', 'code', 'owner' => 'null', 'size' => 26])
{{-- Một bình luận `c` (biến Alpine của x-for) trong $list: tên, lúc viết, nút Sửa/Xóa của người viết, nội dung. Đợt 24:
     bình luận soạn bằng editor là HTML đã lọc ở máy chủ (vẽ bằng x-html, ảnh bấm để xem lớn), bình luận cũ là chữ thường
     (link, @tên được tô); sửa bằng editor như ô viết. Dùng ở comment-thread và bình luận gắn chữ của page. --}}
<div class="group/cm flex gap-2.5" x-data="{ editing: false, cd: { body: '' },
        save() { if (this.cd.body && $store.tasks.editComment(c, this.cd.body, {{ $code }})) this.editing = false },
        view(e) { const imgs = [...e.currentTarget.querySelectorAll('img')]; if (e.target.tagName === 'IMG') $dispatch('open-lightbox', { items: imgs.map((i) => ({ url: i.src, name: i.alt || 'Image' })), i: imgs.indexOf(e.target) }) } }">
    <x-avatar-js expr="c.by" :size="$size" class="mt-0.5" />
    <div class="min-w-0 flex-1">
        <p class="flex h-6 items-center gap-2 text-[12px] text-fg-3">
            <span class="truncate text-[13px] font-semibold text-fg" x-text="c.by"></span>
            <span class="shrink-0 num" x-text="$store.tasks.fmtWhen(new Date(c.at))"></span><span x-show="c.edited">(edited)</span>
            <span x-show="c.by === $store.tasks.me && !editing && $store.tasks.canComment({{ $code }})" class="ml-auto flex shrink-0 opacity-0 group-hover/cm:opacity-100 focus-within:opacity-100">
                {{ $slot }}
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="cd.body = c.body; editing = true" aria-label="Edit comment" title="Edit"><x-icon name="pencil" :size="13" /></button>
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$dispatch('app-toast', { text: 'Comment deleted', undo: $store.tasks.removeComment({{ $list }}, c), done: 'Comment restored' })" aria-label="Delete comment" title="Delete"><x-icon name="trash-2" :size="13" /></button>
            </span>
        </p>
        <template x-if="!editing && $store.tasks.isHtmlBody(c.body)">
            <div class="rte cmt break-words text-[13px] text-fg-2" x-html="c.body" x-effect="c.body; $nextTick(() => window.kairoTex($el, c.body))" @click="view($event)"></div>
        </template>
        <p x-show="!editing && !$store.tasks.isHtmlBody(c.body)" class="whitespace-pre-wrap break-words text-[13px] text-fg-2"><template x-for="(p, i) in $store.tasks.textParts(c.body, {{ $code }})" :key="i"><span><template x-if="p.href"><a :href="p.href" target="_blank" rel="noopener noreferrer" class="text-accent-text underline underline-offset-2" x-text="p.text"></a></template><template x-if="!p.href"><span :class="p.at && 'font-semibold text-accent-text'" x-text="p.text"></span></template></span></template></p>
        <template x-if="editing">
            <div class="mt-1" @keydown.escape.stop="editing = false">
                <div class="relative rounded-lg border border-accent bg-bg"
                     x-data="editor(cd, { field: 'body', html: true, label: 'Edit comment', files: $store.tasks.canEdit({{ $code }}), code: {{ $code }}, owner: () => ({{ $owner }}) || $store.tasks.project({{ $code }}), submit: () => save() })"
                     x-effect="ready && focus('end')">
                    <div class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true, 'comment' => true])</div>
                    <div data-editor-mount x-ignore class="rte max-h-60 min-h-9 overflow-y-auto px-3 py-2 text-[13px]"></div>
                </div>
                <div class="mt-2 flex justify-end gap-2"><x-btn size="sm" @click="editing = false">Cancel</x-btn><x-btn variant="primary" size="sm" @click="save()">Save</x-btn></div>
            </div>
        </template>
    </div>
</div>
