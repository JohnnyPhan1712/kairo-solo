{{-- Phụ trách: Khang. Thanh việc đang làm trên thanh trên (FR27, BR23).
     Shell thật (components/app-shell.blade.php) đã @include file này; chỉ sửa ở đây, không sửa shell.
     Mockup: khối x-data="nowBar" trong components/shell.blade.php. Đọc khối giờ từ store "tasks" (tasks.js), nên chỉ hiện ở
     trang có window.taskState (Schedule, My tasks, trang dự án, Trash).
     ponytail: trang khác (Inbox, Projects, Settings) chưa có; muốn có thì gửi khối giờ hôm nay kèm mọi trang. --}}
<template x-if="$store.tasks">
<div x-data="nowBar" class="mr-2 flex items-center gap-2 h-8 max-w-[380px] rounded-md border border-line bg-panel pl-2 pr-1 text-[13px]" x-show="cur || next" x-cloak>
    <template x-if="cur">
        <div class="flex min-w-0 items-center gap-2" role="status" :aria-label="'Under way: ' + cur.t.title + ', ' + left + ' left'">
            <svg width="18" height="18" viewBox="0 0 18 18" class="shrink-0 -rotate-90" :style="'color: var(' + (share > 0.25 ? '--ok' : '--warn') + ')'" aria-hidden="true">
                <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-opacity="0.25" stroke-width="2.5" />
                <circle cx="9" cy="9" r="6.5" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" pathLength="100" :stroke-dasharray="Math.round(share * 100) + ' 100'" />
            </svg>
            <button type="button" class="truncate font-semibold hover:underline underline-offset-2" @click="panel = cur.t.id; drawer = false" x-text="cur.t.title" :title="'Open ' + cur.t.title"></button>
            <span class="badge shrink-0" x-show="active.length > 1" x-text="'+' + (active.length - 1)" :title="active.slice(1).map((b) => b.t.title).join(', ')"></span>
            <span class="num shrink-0 tabular-nums" :class="share > 0.25 ? 'text-fg-2' : 'text-warn'" x-text="left"></span>
            <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0 hover:text-ok" @click="$dispatch('app-toast', '“' + cur.t.title + '” completed'); $store.tasks.toggleDone(cur.t)" :aria-label="'Mark complete: ' + cur.t.title" title="Mark complete"><x-icon name="circle-check" :size="16" /></button>
        </div>
    </template>
    <template x-if="!cur && next">
        <a class="flex min-w-0 items-center gap-2 pr-1.5 text-fg-2" href="{{ url('/schedule') }}" title="Open Schedule">
            <x-icon name="clock" :size="15" class="shrink-0 text-fg-3" /><span class="shrink-0 text-fg-3">Next</span><span class="truncate" x-text="next.t.title"></span><span class="num shrink-0 text-fg-3" x-text="nextAt"></span>
        </a>
    </template>
</div>
</template>
