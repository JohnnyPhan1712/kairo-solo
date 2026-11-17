{{-- MESSAGES (Asana's Messages tab): topics of the project that belong to no task. A message goes to every member; its
     replies use the same comment box as a task. Project tabs only, one at most. Sits inside taskView. --}}
<template x-if="type === 'messages'">
    <div class="min-h-0 flex-1 overflow-auto" x-data="{ writing: false, title: '', body: '', ask: null }">
        <div class="mx-auto flex max-w-[760px] flex-col gap-4 px-6 pt-5 pb-24">
            <template x-if="st.canTalk(code)">
                <div class="rounded-lg border border-line bg-panel">
                    <button type="button" x-show="!writing" class="flex h-14 w-full items-center gap-3 px-4 text-left text-[14px] text-fg-3 hover:text-fg-2" @click="writing = true; $nextTick(() => $refs.msgTitle.focus())">
                        <x-avatar-js expr="st.me" :size="28" />Send message to members
                    </button>
                    <form x-show="writing" x-cloak class="flex flex-col gap-3 p-4" @keydown.escape.stop="writing = false"
                          @submit.prevent="if (st.addMessage(code, title, body)) { writing = false; title = body = ''; $dispatch('app-toast', 'Message sent to the members of ' + st.pname(code)) } else $dispatch('app-toast', 'A message needs a subject and some text')">
                        <p class="flex items-center gap-2 text-[12px] text-fg-3"><x-icon name="users" :size="13" /><span x-text="'To: every member of ' + st.pname(code) + ' (' + st.members(code).length + ')'"></span></p>
                        <input x-ref="msgTitle" class="input text-[15px] font-semibold" x-model="title" placeholder="Subject" aria-label="Subject" maxlength="255">
                        <div class="relative">
                            <textarea class="input" rows="4" x-model="body" placeholder="Write your message. Type @ to mention a member." aria-label="Message"></textarea>
                            <ul x-show="st.mentionPicks(body, code).length" x-cloak class="absolute left-0 top-full z-10 mt-1 w-56 rounded-lg border border-line-strong bg-raised p-1 shadow-lg" role="listbox" aria-label="Mention a member">
                                <template x-for="n in st.mentionPicks(body, code)" :key="n">
                                    <li><button type="button" role="option" aria-selected="false" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="body = st.pickMention(body, n)"><x-avatar-js expr="n" :size="20" /><span x-text="n"></span></button></li>
                                </template>
                            </ul>
                        </div>
                        <div class="flex justify-end gap-2"><x-btn size="sm" @click="writing = false">Cancel</x-btn><x-btn variant="primary" size="sm" type="submit">Send</x-btn></div>
                    </form>
                </div>
            </template>

            <template x-for="m in st.projectMessages(code)" :key="m.id">
                <article class="rounded-lg border border-line bg-panel" :aria-label="m.title">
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
                            <p class="mt-3 whitespace-pre-wrap break-words text-[14px] text-fg-2"><template x-for="(p, i) in st.textParts(m.body, code)" :key="i"><span><template x-if="p.href"><a :href="p.href" target="_blank" rel="noopener noreferrer" class="text-accent-text underline underline-offset-2" x-text="p.text"></a></template><template x-if="!p.href"><span :class="p.at && 'font-semibold text-accent-text'" x-text="p.text"></span></template></span></template></p>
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
