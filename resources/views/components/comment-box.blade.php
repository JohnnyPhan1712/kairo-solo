@props(['list', 'code', 'url' => 'null', 'label' => 'Comment', 'placeholder' => 'Add a comment or @mention a teammate', 'owner' => 'null', 'extra' => '{}', 'avatar' => true, 'simple' => false, 'open' => false])
{{-- Đợt 24, ô viết bình luận như Asana: soạn bằng editor của Page (đậm, nghiêng, danh sách, link, "/" menu); bấm vào ô
     mới hiện thanh định dạng; chân ô có + (tệp: ảnh nằm trong bình luận, tệp khác đính vào nơi chứa kèm link), emoji, @
     (thành viên dự án), nút gửi mũi tên; Ctrl/Cmd+Enter gửi. Lưu HTML, máy chủ lọc (CommentService::body).
     $list, $code, $url là biểu thức Alpine (xem comment-thread); $owner: nơi nhận tệp (mặc định dự án); $extra: trường
     thêm của bình luận (thread, quote của bình luận gắn chữ trên page).
     $simple: ô chữ thường như bình luận gắn chữ trên page của Asana (không thanh định dạng, không "/", vẫn @ được), chỉ
     có nút gửi ở góc; $open: dựng sẵn editor và đặt con trỏ (luồng vừa tạo). --}}
<template x-if="$store.tasks.canComment({{ $code }})">
    <div class="flex gap-2.5"
         x-data="{ draft: { body: '' }, live: @js($open),
             send() {
                 const box = Alpine.$data(this.$refs.box);
                 if (!this.draft.body || !$store.tasks.addComment({{ $list }}, this.draft.body, {{ $code }}, {{ $url }}, {{ $extra }})) return;
                 box.reset();
                 $dispatch('comment-sent');
             } }">
        @if ($avatar)<x-avatar-js expr="$store.tasks.me" :size="26" class="mt-1.5" />@endif
        {{-- Chưa bấm: chữ mờ và (như Asana) hàng icon vẽ sẵn để biết có tệp, emoji, @; chưa dựng editor cho từng việc, từng message --}}
        <template x-if="!live">
            <button type="button" class="flex min-w-0 flex-1 flex-col rounded-lg border border-line-strong bg-bg text-left text-[13px] text-fg-3 hover:border-fg-3" @click="live = true" @focus="live = true">
                <span class="block w-full truncate px-3 py-2">{{ $placeholder }}</span>
                @unless ($simple)
                    <span class="flex w-full items-center gap-0.5 px-1.5 pb-1.5" aria-hidden="true">
                        <span class="tb-btn" x-show="$store.tasks.canEdit({{ $code }})"><x-icon name="plus" :size="16" /></span><span class="tb-btn"><x-icon name="smile" :size="16" /></span><span class="tb-btn"><x-icon name="at-sign" :size="16" /></span>
                        <span class="ml-auto grid size-8 place-items-center rounded-md border border-line-strong opacity-40"><x-icon name="arrow-up" :size="16" /></span>
                    </span>
                @endunless
            </button>
        </template>
        <template x-if="live">
        <div x-ref="box" class="relative min-w-0 flex-1 rounded-lg border border-line-strong bg-bg transition-colors focus-within:border-accent"
             x-data="editor(draft, { field: 'body', html: true, simple: @js($simple), label: @js($label), files: $store.tasks.canEdit({{ $code }}), code: {{ $code }}, owner: () => ({{ $owner }}) || $store.tasks.project({{ $code }}), submit: () => send(),
                     placeholder: ({ editor }) => editor.isFocused && !@js($simple) ? 'Type / for menu' : @js($placeholder) })"
             x-effect="ready && !draft.body && focus('end')" @focusin="focused = true" @focusout="leave($event); !@js($open) && !draft.body && !$el.contains($event.relatedTarget) && (live = false)">
            @if ($simple)
                <div data-editor-mount x-ignore class="rte max-h-60 min-h-20 cursor-text overflow-y-auto px-3 pb-10 pt-2 text-[13px]"></div>
                <button type="button" class="absolute bottom-1.5 right-1.5 grid size-8 place-items-center rounded-md border border-line-strong text-fg-2 transition-colors enabled:hover:bg-accent enabled:hover:text-white disabled:opacity-40"
                        :disabled="empty" @mousedown.prevent @click="send()" aria-label="{{ $label }}" title="{{ $label }} (Ctrl+Enter)"><x-icon name="arrow-up" :size="16" /></button>
                {{-- danh sách "@" của editor (fixed) --}}
                @include('shared.editor-bar', ['compact' => true, 'comment' => true, 'only' => 'menus'])
            @else
            <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true, 'comment' => true])</div>
            <div data-editor-mount x-ignore class="rte max-h-60 min-h-9 cursor-text overflow-y-auto px-3 py-2 text-[13px]"></div>
            <div class="flex items-center gap-0.5 px-1.5 pb-1.5" @mousedown="$event.target.closest('button') && $event.preventDefault()">
                <button type="button" class="tb-btn" x-show="$store.tasks.canEdit({{ $code }})" @click="insert({ pick: 'file' })" aria-label="Attach a file" title="Attach a file or image"><x-icon name="plus" :size="16" /></button>
                <x-popover panel-class="p-2">
                    <x-slot:trigger>
                        <button type="button" class="tb-btn" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Emoji" title="Emoji"><x-icon name="smile" :size="16" /></button>
                    </x-slot:trigger>
                    <template x-if="open"><x-emoji-picker pick="insertEmoji(e); close()" /></template>
                </x-popover>
                <button type="button" class="tb-btn" @click="run((c) => c.insertContent('@'))" aria-label="Mention a teammate" title="Mention a teammate"><x-icon name="at-sign" :size="16" /></button>
                <span x-show="!empty" x-cloak class="ml-auto mr-1 text-[11px] text-fg-3">Ctrl+Enter to send</span>
                <button type="button" class="grid size-8 place-items-center rounded-md border border-line-strong text-fg-2 transition-colors enabled:hover:bg-accent enabled:hover:text-white disabled:opacity-40" :class="empty && 'ml-auto'"
                        :disabled="empty" @click="send()" aria-label="{{ $label }}" title="{{ $label }} (Ctrl+Enter)"><x-icon name="arrow-up" :size="16" /></button>
            </div>
            @endif
        </div>
        </template>
    </div>
</template>
<p x-show="!$store.tasks.canComment({{ $code }})" class="text-[12px] text-fg-3">Only the project owner, editors and commenters can write here.</p>
