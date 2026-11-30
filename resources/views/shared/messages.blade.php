{{-- MESSAGES (Asana's Messages tab): topics of the project that belong to no task. A message goes to every member; its
     replies use the same comment box as a task. Project tabs only, one at most. Sits inside taskView. --}}
<template x-if="type === 'messages'">
    <div class="min-h-0 flex-1 overflow-auto"
         x-data="{ writing: false, title: '', draft: { body: '' }, ask: null,
             send() {
                 if (!st.addMessage(code, this.title, this.draft.body)) return $dispatch('app-toast', 'A message needs a subject and some text');
                 this.writing = false; // bỏ editor (x-if); ô HTML lưu ngay nên không còn gì chờ lưu
                 this.title = this.draft.body = '';
                 $dispatch('app-toast', 'Message sent to the members of ' + st.pname(code));
             } }">
        <div class="mx-auto flex max-w-[760px] flex-col gap-4 px-6 pt-5 pb-24">
            <template x-if="st.canTalk(code)">
                <div class="rounded-lg border border-line bg-panel">
                    <button type="button" x-show="!writing" class="flex h-14 w-full items-center gap-3 px-4 text-left text-[14px] text-fg-3 hover:text-fg-2" @click="writing = true">
                        <x-avatar-js expr="st.me" :size="28" />Send message to members
                    </button>
                    {{-- 2026-11-30: thân message soạn bằng editor như trả lời (đậm, danh sách, link, "/" menu, @, tệp); máy chủ lọc HTML --}}
                    <template x-if="writing">
                        <form class="flex flex-col gap-3 p-4" @keydown.escape.stop="writing = false" @submit.prevent="send()">
                            <p class="flex items-center gap-2 text-[12px] text-fg-3"><x-icon name="users" :size="13" /><span x-text="'To: every member of ' + st.pname(code) + ' (' + st.members(code).length + ')'"></span></p>
                            <input class="input text-[15px] font-semibold" x-model="title" x-init="$nextTick(() => $el.focus())" placeholder="Subject" aria-label="Subject" maxlength="255">
                            <div class="relative rounded-lg border border-line-strong bg-bg transition-colors focus-within:border-accent"
                                 x-data="editor(draft, { field: 'body', html: true, label: 'Message', code, owner: () => st.project(code), submit: () => send(),
                                         placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : 'Write your message. Type @ to mention a member.' })"
                                 @focusin="focused = true" @focusout="leave($event)">
                                <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true, 'comment' => true])</div>
                                <div data-editor-mount x-ignore class="rte max-h-96 min-h-24 cursor-text overflow-y-auto px-3 py-2 text-[14px]"></div>
                                <div class="flex items-center gap-0.5 px-1.5 pb-1.5" @mousedown="$event.target.closest('button') && $event.preventDefault()">
                                    <button type="button" class="tb-btn" @click="insert({ pick: 'file' })" aria-label="Attach a file" title="Attach a file or image"><x-icon name="plus" :size="16" /></button>
                                    <x-popover panel-class="p-2">
                                        <x-slot:trigger>
                                            <button type="button" class="tb-btn" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" aria-label="Emoji" title="Emoji"><x-icon name="smile" :size="16" /></button>
                                        </x-slot:trigger>
                                        <template x-if="open"><x-emoji-picker pick="insertEmoji(e); close()" /></template>
                                    </x-popover>
                                    <button type="button" class="tb-btn" @click="run((c) => c.insertContent('@'))" aria-label="Mention a member" title="Mention a member"><x-icon name="at-sign" :size="16" /></button>
                                    <span x-show="!empty" x-cloak class="ml-auto mr-1 text-[11px] text-fg-3">Ctrl+Enter to send</span>
                                </div>
                            </div>
                            <div class="flex justify-end gap-2"><x-btn size="sm" @click="writing = false">Cancel</x-btn><x-btn variant="primary" size="sm" type="submit">Send</x-btn></div>
                        </form>
                    </template>
                </div>
            </template>

            <template x-for="m in st.projectMessages(code)" :key="m.id">
                <article class="rounded-lg border border-line bg-panel" :class="openMsg === m.id && 'hist-new'" :aria-label="m.title" x-init="openMsg === m.id && $nextTick(() => $el.scrollIntoView({ block: 'start' }))">
                    <header class="flex items-center gap-2 border-b border-line px-4 py-2 text-[12px] text-fg-3">
                        <x-icon name="users" :size="13" /><span x-text="'Visible to the members of ' + st.pname(code)"></span>
                        <template x-if="m.by === st.me && st.canTalk(code)">
                            <span class="ml-auto flex items-center gap-2">
                                <button type="button" x-show="ask !== m.id" class="btn btn-quiet btn-icon btn-sm" @click="ask = m.id" :aria-label="'Delete message ' + m.title" title="Delete message"><x-icon name="trash-2" :size="14" /></button>
                                <span x-show="ask === m.id" class="flex items-center gap-2 text-fg-2">Delete it and its replies?
                                    <x-btn variant="danger" size="sm" @click="ask = null; $dispatch('app-toast', { text: 'Message deleted', undo: st.removeMessage(m), done: 'Message restored' })">Delete</x-btn><x-btn size="sm" @click="ask = null">Cancel</x-btn></span>
                            </span>
                        </template>
                    </header>
                    <div class="flex flex-col gap-4 px-4 py-4">
                        <div>
                            <h2 class="text-[16px] font-semibold tracking-tight" x-text="m.title"></h2>
                            <p class="mt-0.5 flex items-center gap-1.5 text-[12px] text-fg-3"><x-avatar-js expr="m.by" :size="18" /><span x-text="'Started ' + st.fmtWhen(new Date(m.at)) + ' by ' + m.by"></span></p>
                            {{-- HTML (soạn bằng editor, đã lọc ở máy chủ) như bình luận; message cũ, MCP là chữ thường --}}
                            <template x-if="st.isHtmlBody(m.body)">
                                <div class="rte cmt mt-3 break-words text-[14px] text-fg-2" x-html="m.body" x-effect="m.body; $nextTick(() => window.kairoTex($el, m.body))"
                                     @click="if ($event.target.tagName === 'IMG') { const imgs = [...$el.querySelectorAll('img')]; $dispatch('open-lightbox', { items: imgs.map((i) => ({ url: i.src, name: i.alt || 'Image' })), i: imgs.indexOf($event.target) }) }"></div>
                            </template>
                            <p x-show="!st.isHtmlBody(m.body)" class="mt-3 whitespace-pre-wrap break-words text-[14px] text-fg-2"><template x-for="(p, i) in st.textParts(m.body, code)" :key="i"><span><template x-if="p.href"><a :href="p.href" target="_blank" rel="noopener noreferrer" class="text-accent-text underline underline-offset-2" x-text="p.text"></a></template><template x-if="!p.href"><span :class="p.at && 'font-semibold text-accent-text'" x-text="p.text"></span></template></span></template></p>
                        </div>
                        <div class="border-t border-line pt-4">
                            <x-comment-thread list="m.replies" code="code" url="'/messages/' + m.id + '/comments'" label="Reply" placeholder="Reply or @mention a teammate" />
                        </div>
                    </div>
                </article>
            </template>

            <x-empty x-show="!st.projectMessages(code).length" icon="message-square" title="No messages yet" text="Use messages for what belongs to no single task: plans, meetings, announcements. Talk about one task in its comments." />
        </div>
    </div>
</template>
