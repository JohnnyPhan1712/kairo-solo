{{-- Đợt 25: thẻ người như hovercard của Asana khi rê lên avatar hay tên có data-person: tên, email, About me, đang nghỉ đến
     ngày nào. Dữ liệu: window.kairoPeople (người cùng dự án). Chỉ để xem nên không nhận focus. --}}
<div x-data="hovercard" x-show="p" x-cloak @mouseenter="over = true" @mouseleave="over = false; p = null"
     class="fixed z-[70] w-72 rounded-lg border border-line-strong bg-raised p-4 text-[13px] shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" :style="`left: ${x}px; top: ${y}px`" role="tooltip">
    <template x-if="p">
        <div class="flex gap-3">
            <span class="avatar inline-grid size-10 shrink-0 place-items-center rounded-full text-[14px] font-bold" :data-av="avIndex(name)" x-text="name.split(' ').map((w) => w[0]).slice(0, 2).join('')"></span>
            <div class="min-w-0">
                <p class="flex items-center gap-1.5 font-semibold"><span class="truncate" x-text="name"></span><template x-if="until"><span class="flex shrink-0 items-center gap-1 font-normal text-fg-3"><x-icon name="bell-off" :size="13" />(away)</span></template></p>
                <p class="truncate text-fg-3" x-text="p.email"></p>
                <p x-show="until" class="mt-1.5 text-warn" x-text="'Out of office until ' + new Date(until + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' })"></p>
                <p x-show="p.about" class="mt-1.5 whitespace-pre-line text-fg-2" x-text="p.about"></p>
            </div>
        </div>
    </template>
</div>
