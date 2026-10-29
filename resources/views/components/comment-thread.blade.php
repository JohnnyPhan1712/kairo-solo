@props(['list', 'code', 'url' => 'null', 'label' => 'Comment', 'placeholder' => 'Add a comment or @mention a teammate'])
{{-- Comments of a task (t.comments) or replies to a message (m.replies): a flat list, oldest first, then the box to write.
     Plain text; links and @mentions of the project's members are picked out when drawn. Only the writer edits or
     deletes a comment; a viewer of the project only reads. $list, $code and $url (where the real app POSTs a new
     comment) are Alpine expressions. --}}
<div x-data="{ text: '', edit: null, draft: '' }" class="flex flex-col gap-3">
    <ul x-show="{{ $list }}.length" class="flex flex-col gap-3">
        <template x-for="c in {{ $list }}" :key="c.id">
            <li class="group/cm flex gap-2.5">
                <x-avatar-js expr="c.by" :size="26" class="mt-0.5" />
                <div class="min-w-0 flex-1">
                    <p class="flex h-6 items-center gap-2 text-[12px] text-fg-3">
                        <span class="text-[13px] font-semibold text-fg" x-text="c.by"></span>
                        <span class="num" x-text="$store.tasks.fmtWhen(new Date(c.at))"></span><span x-show="c.edited">(edited)</span>
                        <span x-show="c.by === $store.tasks.me && edit !== c.id && $store.tasks.canTalk({{ $code }})" class="ml-auto flex opacity-0 group-hover/cm:opacity-100 focus-within:opacity-100">
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="edit = c.id; draft = c.body" aria-label="Edit comment" title="Edit"><x-icon name="pencil" :size="13" /></button>
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$dispatch('app-toast', { text: 'Comment deleted', undo: $store.tasks.removeComment({{ $list }}, c), done: 'Comment restored' })" aria-label="Delete comment" title="Delete"><x-icon name="trash-2" :size="13" /></button>
                        </span>
                    </p>
                    <p x-show="edit !== c.id" class="whitespace-pre-wrap break-words text-[13px] text-fg-2"><template x-for="(p, i) in $store.tasks.textParts(c.body, {{ $code }})" :key="i"><span><template x-if="p.href"><a :href="p.href" target="_blank" rel="noopener noreferrer" class="text-accent-text underline underline-offset-2" x-text="p.text"></a></template><template x-if="!p.href"><span :class="p.at && 'font-semibold text-accent-text'" x-text="p.text"></span></template></span></template></p>
                    <form x-show="edit === c.id" x-cloak class="mt-1 flex flex-col gap-2" @submit.prevent="$store.tasks.editComment(c, draft, {{ $code }}) && (edit = null)" @keydown.escape.stop="edit = null">
                        <textarea class="input" rows="2" x-model="draft" aria-label="Edit comment" @keydown.ctrl.enter.prevent="$store.tasks.editComment(c, draft, {{ $code }}) && (edit = null)"></textarea>
                        <div class="flex justify-end gap-2"><x-btn size="sm" @click="edit = null">Cancel</x-btn><x-btn variant="primary" size="sm" type="submit">Save</x-btn></div>
                    </form>
                </div>
            </li>
        </template>
    </ul>

    <template x-if="$store.tasks.canTalk({{ $code }})">
        <form class="flex gap-2.5" @submit.prevent="$store.tasks.addComment({{ $list }}, text, {{ $code }}, {{ $url }}) && (text = '')">
            <x-avatar-js expr="$store.tasks.me" :size="26" class="mt-1" />
            <div class="relative min-w-0 flex-1">
                <textarea class="input" rows="2" x-model="text" :placeholder="@js($placeholder)" aria-label="{{ $label }}" @keydown.ctrl.enter.prevent="$store.tasks.addComment({{ $list }}, text, {{ $code }}, {{ $url }}) && (text = '')"></textarea>
                {{-- "@" plus the start of a name offers the project's members, like Asana's --}}
                <ul x-show="$store.tasks.mentionPicks(text, {{ $code }}).length" x-cloak class="absolute left-0 bottom-full z-10 mb-1 w-56 rounded-lg border border-line-strong bg-raised p-1 shadow-lg" role="listbox" aria-label="Mention a member">
                    <template x-for="n in $store.tasks.mentionPicks(text, {{ $code }})" :key="n">
                        <li><button type="button" role="option" aria-selected="false" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="text = $store.tasks.pickMention(text, n); $el.closest('form').querySelector('textarea').focus()">
                            <x-avatar-js expr="n" :size="20" /><span x-text="n"></span></button></li>
                    </template>
                </ul>
                <div x-show="text.trim()" x-cloak class="mt-2 flex items-center gap-2">
                    <span class="text-[12px] text-fg-3">Ctrl+Enter to send</span>
                    <x-btn variant="primary" size="sm" type="submit" class="ml-auto">{{ $label }}</x-btn>
                </div>
            </div>
        </form>
    </template>
    <p x-show="!$store.tasks.canTalk({{ $code }})" class="text-[12px] text-fg-3">Only the project owner and editors can write here.</p>
</div>
