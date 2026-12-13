{{-- The one toast of a screen, at the bottom (inside <x-app-shell>). $dispatch('app-toast', 'Saved') shows a note for a moment.
     A delete (or an import) passes { text, undo, done }: undo is the function that puts things back, done the note after
     it. That toast stays 10 seconds by default (longer while the pointer or focus is on it) and offers Undo + Dismiss;
     Ctrl+Z stays active for 60 seconds (matching AuditService::UNDO_SECONDS) even after the toast auto-hides, is dismissed,
     or is replaced by a plain info toast, unless the cursor is in a field (UC15.01, BR15.04, BR15.06, FR39). --}}
<div x-data="{ cur: null, timer: null, left: 0, since: 0, pendingUndo: null, undoTimer: null, busy: false,
        show(d) {
            this.cur = typeof d === 'string' ? { text: d, kind: 'ok' } : { kind: d.undo ? 'undo' : 'ok', ...d };
            if (d && typeof d === 'object' && typeof d.undo === 'function') {
                clearTimeout(this.undoTimer);
                this.pendingUndo = { undo: d.undo, done: d.done || 'Restored', expiresAt: Date.now() + 60000 };
                this.undoTimer = setTimeout(() => { this.pendingUndo = null }, 60000);
            }
            const sec = (window.kairoPrefs || {}).toastSeconds; // Đợt 25, Settings › Display
            const ms = sec ? sec * 1000 : this.cur.kind === 'undo' ? 10000 : this.cur.kind === 'ok' && !this.cur.href ? 2600 : 6000;
            this.start(ms);
        },
        start(ms) { clearTimeout(this.timer); this.left = ms; this.since = Date.now(); this.timer = setTimeout(() => this.cur = null, ms) },
        dismiss() { clearTimeout(this.timer); this.cur = null },
        hold() { if (this.cur && this.cur.kind !== 'ok') { clearTimeout(this.timer); this.left -= Date.now() - this.since } },
        go() { if (this.cur && this.cur.kind !== 'ok') this.start(Math.max(this.left, 1500)) },
        // undo may return a promise (the real app calls POST /undo/{batch}); a rejection shows its reason (UC15.01 3a)
        async undo() {
            if (this.busy) return;
            const src = this.cur?.kind === 'undo' ? this.cur : (this.pendingUndo && Date.now() < this.pendingUndo.expiresAt ? this.pendingUndo : null);
            if (!src) return;
            this.busy = true;
            clearTimeout(this.timer);
            clearTimeout(this.undoTimer);
            this.pendingUndo = null;
            try {
                await src.undo();
                this.show(src.done || 'Restored');
            } catch (e) {
                this.show({ kind: 'error', text: e.message });
            } finally {
                this.busy = false;
            }
        },
        key(e) {
            if (!(e.ctrlKey || e.metaKey) || e.shiftKey || e.altKey || (e.key || '').toLowerCase() !== 'z') return;
            if (e.target.closest('input, textarea, select, [contenteditable]')) return;
            const hasUndo = this.cur?.kind === 'undo' || (this.pendingUndo && Date.now() < this.pendingUndo.expiresAt);
            if (!hasUndo) return;
            e.preventDefault();
            this.undo();
        } }"
     @app-toast.window="show($event.detail)" @keydown.window="key($event)"
     data-toast class="fixed bottom-5 left-1/2 z-[60] w-max max-w-[calc(100vw-2rem)] -translate-x-1/2" role="status" aria-live="polite">
    <template x-if="cur">
        <div x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 translate-y-1"
             @mouseenter="hold()" @mouseleave="go()" @focusin="hold()" @focusout="go()"
             class="flex items-center gap-2 rounded-md border border-line-strong bg-raised py-2 pl-3.5 text-[13px] shadow-[0_10px_28px_-8px_var(--shade)]"
             :class="cur.kind === 'ok' && !cur.href ? 'pr-3.5' : 'pr-1.5'">
            <template x-if="cur.kind === 'ok'"><x-icon name="circle-check" :size="15" class="shrink-0 text-ok" /></template>
            <template x-if="cur.kind === 'undo'"><x-icon name="trash-2" :size="15" class="shrink-0 text-fg-3" /></template>
            <template x-if="cur.kind === 'error'"><x-icon name="circle-minus" :size="15" class="shrink-0 text-fg-2" /></template>
            <span class="flex flex-col"><span x-text="cur.text"></span><span x-show="cur.sub" class="text-[12px] text-fg-3" x-text="cur.sub"></span></span>
            {{-- { text, href }: liên kết mở thứ vừa tạo (nút + Create) --}}
            <a x-show="cur.href" :href="cur.href" class="btn btn-quiet btn-sm font-semibold text-accent-text">Open</a>
            <template x-if="cur.kind === 'undo'">
                <button type="button" class="btn btn-quiet btn-sm ml-1 font-semibold text-accent-text" @click="undo()" title="Undo (Ctrl+Z)">
                    Undo<kbd class="ml-1 rounded border border-line px-1 text-[11px] font-normal text-fg-3">Ctrl Z</kbd></button>
            </template>
            <template x-if="cur.kind !== 'ok' || cur.href">
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="dismiss()" aria-label="Dismiss" title="Dismiss"><x-icon name="x" :size="14" /></button>
            </template>
        </div>
    </template>
</div>
