{{-- Đợt 23, xem ảnh lớn như Asana. Mở bằng window 'open-lightbox' với { items: [{ url, name, at }], i } (ảnh trong editor,
     ảnh đính kèm của việc). Thanh trên: tên tệp (và lúc tải lên), − % + và vừa khung, Download, đóng. Nhiều ảnh thì hai nút
     hai bên hoặc ← →. Esc đóng; phím chỉ xử lý trong hộp (focus nằm trong hộp) nên không đóng luôn panel việc phía sau. --}}
<div x-data="{ items: [], i: 0, zoom: 0, fit: 1, back: null,
        get cur() { return this.items[this.i] },
        get pct() { return Math.round((this.zoom || this.fit) * 100) + '%' },
        open(d) {
            if (!d || !d.items || !d.items.length) return;
            this.back = document.activeElement;
            this.items = d.items; this.i = Math.min(d.i || 0, d.items.length - 1); this.zoom = 0;
            this.$nextTick(() => this.$refs.close.focus());
        },
        close() { this.items = []; this.back && this.back.focus && this.back.focus() },
        go(n) { if (this.items.length > 1) { this.i = (this.i + n + this.items.length) % this.items.length; this.zoom = 0 } },
        // bước 25%, từ mức đang thấy (vừa khung hoặc đã phóng)
        step(n) { const z = this.zoom || this.fit; this.zoom = Math.min(4, Math.max(0.1, Math.round((z + n * 0.25) * 4) / 4 || 0.1)) },
        measure(img) { if (!this.zoom && img.naturalWidth) this.fit = Math.min(1, img.clientWidth / img.naturalWidth) },
        // Tab chỉ đi vòng trong hộp
        trap(e) {
            const list = [...this.$root.querySelectorAll('a[href], button:not([disabled])')].filter((b) => b.offsetParent);
            const k = list.indexOf(document.activeElement);
            if (e.shiftKey ? k <= 0 : k === list.length - 1) { e.preventDefault(); list[e.shiftKey ? list.length - 1 : 0].focus() }
        } }"
     @open-lightbox.window="open($event.detail)">
    <template x-if="cur">
        <section role="dialog" aria-modal="true" :aria-label="cur.name" class="fixed inset-0 z-[60] flex flex-col bg-[oklch(0.16_0_0/0.96)] text-[oklch(0.96_0_0)]"
                 @keydown.escape.stop.prevent="close()" @keydown.left.stop="go(-1)" @keydown.right.stop="go(1)" @keydown.tab="trap($event)">
            <header class="flex h-14 shrink-0 items-center gap-3 border-b border-white/10 px-4">
                <div class="min-w-0 flex-1">
                    <p class="truncate text-[14px] font-semibold" x-text="cur.name"></p>
                    <p x-show="cur.at" class="truncate text-[12px] text-white/60" x-text="cur.at"></p>
                </div>
                <div class="flex shrink-0 items-center rounded-md border border-white/25" role="group" aria-label="Zoom">
                    <button type="button" class="grid h-8 w-8 place-items-center hover:bg-white/10" @click="step(-1)" aria-label="Zoom out" title="Zoom out"><x-icon name="minus" :size="16" /></button>
                    <span class="w-14 text-center text-[13px] num" x-text="pct" aria-live="polite"></span>
                    <button type="button" class="grid h-8 w-8 place-items-center hover:bg-white/10" @click="step(1)" aria-label="Zoom in" title="Zoom in"><x-icon name="plus" :size="16" /></button>
                    <span class="h-5 w-px bg-white/25" aria-hidden="true"></span>
                    <button type="button" class="grid h-8 w-8 place-items-center hover:bg-white/10" @click="zoom = 0" :aria-pressed="!zoom" aria-label="Fit to screen" title="Fit to screen"><x-icon name="minimize-2" :size="15" /></button>
                </div>
                <div class="flex flex-1 items-center justify-end gap-1">
                    <a :href="cur.url" :download="cur.name" class="flex h-8 items-center gap-1.5 rounded-md px-2.5 text-[13px] hover:bg-white/10"><x-icon name="download" :size="16" />Download</a>
                    <button type="button" x-ref="close" class="grid h-8 w-8 place-items-center rounded-md hover:bg-white/10" @click="close()" aria-label="Close" title="Close (Esc)"><x-icon name="x" :size="18" /></button>
                </div>
            </header>
            <div class="relative min-h-0 flex-1">
                <div class="absolute inset-0 overflow-auto p-8" :class="!zoom && 'grid place-items-center'" @click.self="close()">
                    <img :src="cur.url" :alt="cur.name" class="mx-auto block" :class="!zoom && 'max-h-full max-w-full object-contain'"
                         :style="zoom ? 'max-width:none;width:' + Math.round($el.naturalWidth * zoom) + 'px' : ''" @load="measure($el)" x-effect="zoom; i; $nextTick(() => measure($el))">
                </div>
                <template x-if="items.length > 1">
                    <div>
                        <button type="button" class="absolute left-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-md bg-white/10 hover:bg-white/20" @click="go(-1)" aria-label="Previous image" title="Previous image (←)"><x-icon name="chevron-left" :size="20" /></button>
                        <button type="button" class="absolute right-4 top-1/2 grid h-10 w-10 -translate-y-1/2 place-items-center rounded-md bg-white/10 hover:bg-white/20" @click="go(1)" aria-label="Next image" title="Next image (→)"><x-icon name="chevron-right" :size="20" /></button>
                    </div>
                </template>
            </div>
            {{-- Đợt 24, như Asana: dải ảnh nhỏ ở đáy, ảnh đang xem có viền; bấm để chuyển --}}
            <div x-show="items.length > 1" class="flex shrink-0 justify-center gap-2 overflow-x-auto px-4 pb-4 pt-1" role="group" aria-label="Images">
                <template x-for="(it, k) in items" :key="k">
                    <button type="button" class="h-14 w-20 shrink-0 overflow-hidden rounded-md border-2 transition-opacity" :class="k === i ? 'border-white opacity-100' : 'border-transparent opacity-60 hover:opacity-100'"
                            @click="i = k; zoom = 0" :aria-label="'Image ' + (k + 1) + ' of ' + items.length + ': ' + it.name" :aria-current="k === i"><img :src="it.url" alt="" loading="lazy" class="h-full w-full object-cover"></button>
                </template>
            </div>
        </section>
    </template>
</div>
