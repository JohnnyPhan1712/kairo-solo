{{-- Thanh thẻ dưới góc phải như Asana (BR06.11, BR07.02): Draft message (teleport từ create/partials/top-bar vào #dock-draft), mỗi việc đang
     tới giờ trong Schedule một thẻ (vòng thời gian, còn lại, Mark complete), Next chỉ trong 15 phút trước giờ, đồng hồ đang đếm (Stop).
     Bấm tên trên thẻ mở việc toàn trang (sự kiện open-task ở app-shell). Dữ liệu: Alpine.data('nowBar') (tasks/widgets.js), store
     'timer' (tasks/time-entries.js). --}}
@php
    $card = 'pointer-events-auto flex h-12 min-w-0 max-w-[340px] items-center gap-2.5 rounded-t-lg border border-b-0 border-line-strong bg-panel pl-4 pr-2 text-[13px] shadow-[0_-8px_30px_-8px_var(--shade)]';
@endphp
<div data-dock class="pointer-events-none fixed right-6 bottom-0 z-[45] flex max-w-[calc(100vw-1rem)] items-end justify-end gap-3 max-md:right-2 max-md:flex-wrap">
    <div id="dock-draft" class="contents"></div>
    <template x-if="$store.tasks">
        <div x-data="nowBar" class="contents">
            <template x-for="b in active" :key="b.t.id + '-' + b.start">
                <div class="{{ $card }}">
                    <svg width="18" height="18" viewBox="0 0 18 18" class="shrink-0 -rotate-90" :style="'color: var(' + (share(b) > 0.25 ? '--ok' : '--warn') + ')'" aria-hidden="true">
                        <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5" />
                        <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" pathLength="100" :stroke-dasharray="Math.round(share(b) * 100) + ' 100'" />
                    </svg>
                    <span class="num shrink-0 font-semibold tabular-nums" :class="share(b) > 0.25 ? 'text-fg-2' : 'text-warn'" x-text="left(b)"></span>
                    <button type="button" class="min-w-0 truncate hover:underline underline-offset-2" @click="$dispatch('open-task', b.t.id)" :title="'Open ' + b.t.title"><span class="sr-only">Under way:</span> <span x-text="b.t.title"></span></button>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 hover:text-ok" @click="$store.tasks.toggleDone(b.t)" :aria-label="'Mark complete: ' + b.t.title" title="Mark complete"><x-icon name="circle-check" :size="16" /></button>
                </div>
            </template>
            <template x-if="!active.length && next">
                <div class="{{ $card }} pr-4">
                    <x-icon name="clock" :size="16" class="shrink-0 text-fg-3" />
                    <span class="shrink-0 text-fg-3">Next</span>
                    <button type="button" class="min-w-0 truncate hover:underline underline-offset-2" @click="$dispatch('open-task', next.t.id)" :title="'Open ' + next.t.title" x-text="next.t.title"></button>
                    <span class="num shrink-0 text-fg-3" x-text="at(next)"></span>
                </div>
            </template>
        </div>
    </template>
    <template x-if="$store.timer.cur">
        <div class="{{ $card }}">
            <button type="button" class="flex min-w-0 items-center gap-2.5" @click="$store.timer.open()" :title="'Open ' + $store.timer.cur.title">
                <x-icon name="timer" :size="18" class="shrink-0" />
                <span class="sr-only">Timer:</span><span class="num shrink-0 font-semibold" x-text="$store.timer.elapsed"></span>
                <span class="min-w-0 truncate" x-text="$store.timer.cur.title"></span>
            </button>
            <button type="button" class="grid size-7 shrink-0 place-items-center rounded-full hover:bg-hover" @click="$store.timer.stop()" :disabled="$store.timer.busy" aria-label="Stop timer" title="Stop timer"><x-timer-dot /></button>
        </div>
    </template>
</div>
