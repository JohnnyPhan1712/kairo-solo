{{-- The one toast of a screen, at the bottom (inside <x-shell>). $dispatch('app-toast', 'Saved') shows a note for a moment.
     A delete (or an import) passes { text, undo, done }: undo is the function that puts things back, done the note after
     it. That toast stays about 6 seconds, longer while the pointer or focus is on it, and offers Undo; Ctrl+Z does the
     same while it shows, unless the cursor is in a field (so typing keeps its own undo) (UC37, BR40, FR39). A later toast
     replaces it: what was deleted is then in Trash. Undo can fail when the place it lived in is gone (UC37 3a); the
     mockup store fakes that. --}}
<div x-data="{ cur: null, timer: null, left: 0, since: 0,
        show(d) {
            this.cur = typeof d === 'string' ? { text: d, kind: 'ok' } : { kind: d.undo ? 'undo' : 'ok', ...d };
            const sec = (window.kairoPrefs || {}).toastSeconds; // Đợt 25, Settings › Display
            this.start(sec ? sec * 1000 : this.cur.kind === 'ok' && !this.cur.href ? 2600 : 6000);
        },
        start(ms) { clearTimeout(this.timer); this.left = ms; this.since = Date.now(); this.timer = setTimeout(() => this.cur = null, ms) },
        hold() { if (this.cur && this.cur.kind !== 'ok') { clearTimeout(this.timer); this.left -= Date.now() - this.since } },
        go() { if (this.cur && this.cur.kind !== 'ok') this.start(Math.max(this.left, 1500)) },
        // undo may return a promise (the real app calls POST /undo/{batch}); a rejection shows its reason (UC37 3a)
        async undo() {
            const c = this.cur;
            if (!c || c.kind !== 'undo') return;
            if ((this.$store.mockup || {}).undo === 'fail')
                return this.show({ kind: 'error', text: 'Could not undo: its project was archived a moment ago. Ask the project owner to restore it.' });
            clearTimeout(this.timer);
            try {
                await c.undo();
                this.show(c.done || 'Restored');
            } catch (e) {
                this.show({ kind: 'error', text: e.message });
            }
        },
        key(e) {
            if (!this.cur || this.cur.kind !== 'undo' || !(e.ctrlKey || e.metaKey) || e.shiftKey || e.key.toLowerCase() !== 'z') return;
            if (e.target.closest('input, textarea, select, [contenteditable]')) return;
            e.preventDefault();
            this.undo();
        } }"
     @app-toast.window="show($event.detail)" @keydown.window="key($event)"
     class="fixed bottom-5 left-1/2 z-[60] w-max max-w-[calc(100vw-2rem)] -translate-x-1/2" role="status" aria-live="polite">
    <template x-if="cur">
        <div x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 translate-y-1"
             @mouseenter="hold()" @mouseleave="go()" @focusin="hold()" @focusout="go()"
             class="flex items-center gap-2 rounded-md border border-line-strong bg-raised py-2 pl-3.5 text-[13px] shadow-[0_10px_28px_-8px_oklch(0_0_0/0.7)]"
             :class="cur.kind === 'ok' ? 'pr-3.5' : 'pr-1.5'">
            <template x-if="cur.kind === 'ok'"><x-icon name="circle-check" :size="15" class="shrink-0 text-ok" /></template>
            <template x-if="cur.kind === 'undo'"><x-icon name="trash-2" :size="15" class="shrink-0 text-fg-3" /></template>
            <template x-if="cur.kind === 'error'"><x-icon name="circle-minus" :size="15" class="shrink-0 text-fg-2" /></template>
            <span x-text="cur.text"></span>
            {{-- { text, href }: liên kết mở thứ vừa tạo (nút + Create) --}}
            <a x-show="cur.href" :href="cur.href" class="btn btn-quiet btn-sm font-semibold text-accent-text">Open</a>
            <template x-if="cur.kind === 'undo'">
                <button type="button" class="btn btn-quiet btn-sm ml-1 font-semibold text-accent-text" @click="undo()" title="Undo (Ctrl+Z)">
                    Undo<kbd class="ml-1 rounded border border-line px-1 text-[11px] font-normal text-fg-3">Ctrl Z</kbd></button>
            </template>
            <template x-if="cur.kind === 'error'">
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="cur = null" aria-label="Dismiss" title="Dismiss"><x-icon name="x" :size="14" /></button>
            </template>
        </div>
    </template>
</div>
