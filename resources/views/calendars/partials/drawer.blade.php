{{-- Phụ trách: Khang. Ngăn Lịch bên phải, mở bằng nút Lịch (biến drawer của <body>).
     Shell thật (components/app-shell.blade.php) đã @include file này; chỉ sửa ở đây, không sửa shell.
     Mockup: components/calendar-drawer.blade.php. Dữ liệu GET /calendar-sources, nạp mỗi lần mở; logic calendarDrawer
     ở modules/calendars.js. Sự kiện kiểu hạn (point) có nút + (Convert, UC27); sự kiện có độ dài chỉ là giờ bận. Ẩn/bỏ ẩn
     từng sự kiện; "Show hidden" dùng chung với Planner, Schedule qua store planner (2026-11-07). --}}
<aside x-cloak x-show="drawer" x-data="calendarDrawer" x-effect="drawer && load()"
       class="panel-slide fixed top-12 right-0 bottom-0 z-30 w-[440px] border-l border-line bg-panel flex flex-col min-h-0 shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]" aria-label="Calendars">
    <div class="flex items-center gap-2 h-12 px-5 border-b border-line shrink-0">
        <h2 class="text-[15px] font-semibold">Calendars</h2>
        {{-- Đồng bộ mọi nguồn (UC26), xong thì nạp lại ngăn --}}
        <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" x-data="calendarSyncAll(@js(auth()->user()?->calendarSources()->pluck('id') ?? []))"
                @click="await run(); load()" :disabled="syncing" aria-label="Sync all calendars" title="Sync all calendars now">
            <x-icon name="refresh-cw" :size="16" x-bind:class="syncing && 'animate-spin'" />
        </button>
        <a href="{{ url('/calendar-sources') }}" class="btn btn-quiet btn-icon btn-sm" aria-label="Manage calendar sources" title="Manage calendar sources"><x-icon name="settings" :size="16" /></a>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="drawer = false" aria-label="Close calendars"><x-icon name="x" :size="16" /></button>
    </div>

    <div x-show="sources && !sources.length" class="p-5">
        <x-empty icon="calendar-x" title="No calendars yet" text="Add the .ics link of your timetable, for example the one Moodle gives you, and its events show up here." />
        <x-btn variant="primary" icon="plus" href="{{ url('/calendar-sources') }}" class="mt-3">Add a calendar</x-btn>
    </div>

    <div x-show="sources?.length" class="flex border-b border-line shrink-0 px-2 overflow-x-auto" role="tablist" aria-label="Calendar sources">
        <template x-for="s in sources || []" :key="s.id">
            <button type="button" role="tab" :data-route="s.color" :aria-selected="tab === s.id" @click="tab = s.id"
                    class="relative flex flex-col items-center gap-0.5 px-4 pt-2.5 pb-2 text-[12px] font-semibold text-fg-3 hover:text-fg aria-selected:text-fg after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-accent">
                <span class="relative"><x-icon name="calendar" :size="20" style="color: var(--ink)" />
                    <span x-show="s.error" class="absolute -top-0.5 -right-1 size-2 rounded-full bg-warn ring-2 ring-panel" aria-hidden="true"></span></span>
                <span class="max-w-[7rem] truncate" x-text="s.name"></span>
            </button>
        </template>
    </div>

    <template x-for="s in sources || []" :key="s.id">
        <section x-show="tab === s.id" role="tabpanel" class="flex-1 min-h-0 flex flex-col" :data-route="s.color">
            <div class="px-5 pt-4 pb-3 flex items-center gap-2">
                <div class="min-w-0">
                    <p class="font-semibold truncate" x-text="s.name"></p>
                    <p class="text-[12px] text-fg-3 truncate" x-text="s.host + ' · Synced ' + ago(s.synced_at)"></p>
                </div>
                <button type="button" class="btn btn-sm ml-auto" :disabled="syncing" @click="sync(s)"><x-icon name="refresh-cw" :size="14" x-bind:class="syncing && 'animate-spin'" />Sync</button>
            </div>

            {{-- New events from this calendar arrive in the Inbox; turn off for calendars that are only for looking at. --}}
            <label class="mx-5 mb-3 flex items-center gap-2.5 text-[13px] text-fg-2">
                <input type="checkbox" role="switch" class="size-4 accent-[var(--accent)]" x-model="s.send_to_inbox" @change="setInbox(s)">
                Send new events to my Inbox
            </label>

            <label x-show="hiddenCount(s) || showHidden" class="mx-5 mb-3 flex items-center gap-2.5 text-[13px] text-fg-2">
                <input type="checkbox" role="switch" class="size-4 accent-[var(--accent)]" x-model="showHidden">
                Show hidden (<span class="num" x-text="hiddenCount(s)"></span>)
            </label>

            <div x-show="s.error" class="mx-5 mb-3 flex items-start gap-2 rounded-md border border-line bg-raised px-3 py-2 text-[12px] text-fg-2">
                <x-icon name="triangle-alert" :size="15" class="text-warn mt-0.5" /><p x-text="s.error"></p>
            </div>

            <div class="flex-1 overflow-y-auto px-3 pb-5">
                <template x-for="d in days(s)" :key="d.date">
                    <div class="mt-2">
                        <div class="relative flex items-center justify-center my-2.5">
                            <div class="absolute inset-0 flex items-center" aria-hidden="true">
                                <div class="w-full border-t border-line"></div>
                            </div>
                            <span class="relative bg-panel px-3 text-[12px] font-bold text-fg tracking-wide" x-text="d.date"></span>
                        </div>
                        <ul class="flex flex-col">
                            <template x-for="e in d.items" :key="e.id">
                                <li class="group flex items-center gap-2 rounded-md px-2 py-1.5 border-t border-line first-of-type:border-t-0 row-hover">
                                    <div class="min-w-0 flex-1 flex items-center gap-1.5 text-[13px]" :class="e.hidden && 'opacity-60'">
                                        <span class="text-fg-3 font-mono text-[12px] num shrink-0 font-medium" x-text="e.time"></span>
                                        <span class="text-fg-3 shrink-0">–</span>
                                        <span class="font-medium text-fg truncate" x-text="e.title" :title="e.title"></span>
                                        <span x-show="e.hidden" class="text-[11px] text-fg-3 italic shrink-0">· Hidden</span>
                                    </div>
                                    {{-- UC27: chỉ sự kiện kiểu hạn thành việc, một sự kiện tối đa một việc (BR25); đã có việc thì + mở việc đó --}}
                                    <span x-show="!e.point" class="badge shrink-0" title="An event with a length is busy time in your Schedule">Busy</span>
                                    <span x-show="e.point && e.task" class="badge shrink-0" title="This event is already a task">Task</span>
                                    <button type="button" x-show="e.point" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="convert(e)"
                                            :aria-label="(e.task ? 'Open the task made from ' : 'Make a task of ') + e.title" :title="e.task ? 'Already a task: open it' : 'Make it a task in My tasks'">
                                        <x-icon name="plus" :size="15" /></button>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="hide(e, !e.hidden)"
                                            :aria-label="(e.hidden ? 'Unhide ' : 'Hide ') + e.title" :title="e.hidden ? 'Show it in Planner and Schedule again' : 'Hide it from Planner and Schedule'">
                                        <x-icon name="eye-off" :size="15" x-show="!e.hidden" /><x-icon name="eye" :size="15" x-show="e.hidden" /></button>
                                </li>
                            </template>
                        </ul>
                    </div>
                </template>
                <div x-show="!days(s).length">
                    <x-empty icon="calendar-x" title="No events to show" text="Earlier events stay in your Schedule. Try syncing again, or check the link in Calendar sources." />
                </div>
            </div>
        </section>
    </template>
</aside>
