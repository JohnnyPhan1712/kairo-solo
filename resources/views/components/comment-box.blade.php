@props(['list', 'code', 'url' => 'null', 'label' => 'Comment', 'placeholder' => 'Add a comment or @mention a teammate'])
{{-- The box to write a comment (or a reply to a message), like Asana's: one line that grows, @ and the send button under
     it. "@" plus the start of a name lists the project's members: ↑ ↓ to move, Enter or Tab to take one, Esc to hide,
     typing more filters. The list is position: fixed (no scrolling parent clips it) and opens above the box, or below
     it when there is no room above. Ctrl+Enter sends. $list, $code and $url are Alpine expressions (see comment-thread). --}}
<template x-if="$store.tasks.canTalk({{ $code }})">
    <form class="flex gap-2.5" @submit.prevent="send()" x-id="['mention']"
          x-data="{ text: '', hi: 0, shut: false, pos: '',
              get picks() { return this.shut ? [] : $store.tasks.mentionPicks(this.text, {{ $code }}) },
              send() { $store.tasks.addComment({{ $list }}, this.text, {{ $code }}, {{ $url }}) && (this.text = '') },
              take(n) { this.text = $store.tasks.pickMention(this.text, n); this.$refs.ta.focus() },
              at() { this.text += (this.text && !/\s$/.test(this.text) ? ' ' : '') + '@'; this.shut = false; this.$refs.ta.focus() },
              key(e) {
                  const n = this.picks.length;
                  if (!n || e.ctrlKey) return;
                  if (e.key === 'ArrowDown' || e.key === 'ArrowUp') this.hi = (this.hi + (e.key === 'ArrowDown' ? 1 : n - 1)) % n;
                  else if (e.key === 'Enter' || e.key === 'Tab') this.take(this.picks[this.hi]);
                  else if (e.key === 'Escape') this.shut = true;
                  else return;
                  e.preventDefault(); e.stopPropagation();
              },
              place(tries = 0) {
                  const p = this.$refs.pop;
                  if (!p.offsetHeight) return tries < 3 && requestAnimationFrame(() => this.place(tries + 1));
                  const a = this.$refs.ta.getBoundingClientRect();
                  const top = a.top - p.offsetHeight - 6 > 8 ? a.top - p.offsetHeight - 6 : Math.min(a.bottom + 6, innerHeight - p.offsetHeight - 8);
                  this.pos = `top:${top}px;left:${Math.max(8, Math.min(a.left - 12, innerWidth - p.offsetWidth - 8))}px`;
              } }"
          x-effect="picks.length && place()">
        <x-avatar-js expr="$store.tasks.me" :size="26" class="mt-1.5" />
        <div class="min-w-0 flex-1 rounded-lg border border-line-strong bg-bg transition-colors focus-within:border-accent">
            <textarea x-ref="ta" rows="1" x-model="text" :placeholder="@js($placeholder)" aria-label="{{ $label }}"
                      role="combobox" aria-autocomplete="list" :aria-expanded="picks.length > 0" :aria-controls="$id('mention')" :aria-activedescendant="picks.length ? $id('mention') + '-' + hi : null"
                      class="block max-h-40 min-h-9 w-full resize-none overflow-y-auto border-0 bg-transparent px-3 pt-2 text-[13px] [field-sizing:content] placeholder:text-fg-3 focus:outline-none focus:ring-0"
                      @input="hi = 0; shut = false" @keydown="key($event)" @keydown.ctrl.enter.prevent="send()"></textarea>
            <div class="flex items-center gap-2 px-1.5 pb-1.5">
                <button type="button" class="btn btn-quiet btn-icon btn-sm font-semibold text-fg-3" @click="at()" aria-label="Mention a teammate" title="Mention a teammate">@</button>
                <span x-show="text.trim()" x-cloak class="ml-auto text-[11px] text-fg-3">Ctrl+Enter to send</span>
                <button type="submit" class="btn btn-primary btn-sm" :class="!text.trim() && 'ml-auto'" :disabled="!text.trim()">{{ $label }}</button>
            </div>
        </div>
        <ul x-ref="pop" x-show="picks.length" x-cloak :id="$id('mention')" :style="pos" role="listbox" aria-label="Mention a member"
            class="fixed z-50 max-h-60 w-64 max-w-[calc(100vw-16px)] overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]">
            <template x-for="(n, i) in picks" :key="n">
                <li :id="$id('mention') + '-' + i" role="option" :aria-selected="i === hi" class="flex h-9 cursor-pointer items-center gap-2 rounded-md px-2 text-[13px]" :class="i === hi && 'bg-hover'"
                    @mousedown.prevent="take(n)" @mouseenter="hi = i">
                    <x-avatar-js expr="n" :size="22" /><span class="truncate" x-text="n"></span>
                </li>
            </template>
        </ul>
    </form>
</template>
<p x-show="!$store.tasks.canTalk({{ $code }})" class="text-[12px] text-fg-3">Only the project owner and editors can write here.</p>
