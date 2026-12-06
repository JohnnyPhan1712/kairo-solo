{{-- Phụ trách: Khang. Ngăn Lịch bên phải, mở bằng nút Lịch (biến drawer của <body>).
     Shell thật (components/app-shell.blade.php) đã @include file này; chỉ sửa ở đây, không sửa shell.
     Mockup: components/calendar-drawer.blade.php. Dữ liệu GET /calendar-sources, nạp mỗi lần mở; logic calendarDrawer
     ở modules/calendars.js. Sự kiện của nguồn Task có nút + (Convert, UC13.03); nguồn Event chỉ là giờ bận. Nút mắt ẩn/bỏ ẩn
     từng sự kiện khỏi Planner, Schedule qua store planner (sự kiện ẩn vẫn ở danh sách này, mờ đi). --}}
<aside x-cloak x-show="drawer" x-data="calendarDrawer" x-effect="drawer && load()"
       class="panel-slide fixed top-12 right-0 bottom-0 z-30 w-[440px] max-w-full border-l border-line bg-panel flex flex-col min-h-0 shadow-[-18px_0_40px_-20px_var(--shade)]" aria-label="Calendars">
    {{-- Đợt 26 như SP: nút › ở mép trái giữa ngăn để thu ngăn lại --}}
    <button type="button" class="absolute left-0 top-1/2 z-20 grid max-md:hidden h-12 w-5 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-md border border-line-strong bg-raised text-fg-2 hover:text-fg" @click="drawer = false" aria-label="Hide calendars" title="Hide calendars"><x-icon name="chevron-right" :size="14" /></button>
    {{-- Đợt 26 như SP: không có hàng tiêu đề; nút + (thêm lịch) nằm cuối hàng tab, mở Settings › Integrations --}}
    <div x-show="sources && !sources.length" class="p-5">
        <x-empty icon="calendar-x" title="No calendars yet" text="Add the .ics link of your timetable, for example the one Moodle gives you, and its events show up here." />
        <x-btn variant="primary" icon="plus" @click="drawer = false; $dispatch('open-settings', 'integrations?add=1')" class="mt-3">Add a calendar</x-btn>
    </div>

    {{-- Hàng tab cuộn riêng, nút + luôn hiện sát mép phải (2026-12-02). Khoảng đệm pr-6 nằm dưới mép mờ khi cuộn hết nên mép mờ không che tab cuối; 15px chừa chỗ thanh trượt --}}
    <div x-show="sources?.length" class="flex border-b border-line shrink-0">
        <div class="flex min-w-0 flex-1 overflow-x-auto pl-2 pr-6" role="tablist" aria-label="Calendar sources">
        <template x-for="s in sources || []" :key="s.id">
            <button type="button" role="tab" :data-route="s.color" :aria-selected="tab === s.id" @click="tab = s.id"
                    class="relative flex flex-col items-center gap-0.5 px-4 pt-2.5 pb-2 text-[12px] font-semibold text-fg-3 hover:text-fg aria-selected:text-fg after:absolute after:inset-x-2 after:bottom-0 after:h-0.5 after:rounded-full after:bg-transparent aria-selected:after:bg-accent">
                <span class="relative"><x-icon name="calendar" :size="20" style="color: var(--ink)" />
                    <span x-show="s.error" class="absolute -top-0.5 -right-1 size-2 rounded-full bg-warn ring-2 ring-panel" aria-hidden="true"></span></span>
                <span class="max-w-[7rem] truncate" x-text="s.name"></span>
            </button>
        </template>
        </div>
        <span class="pointer-events-none relative -ml-10 mb-[15px] w-10 shrink-0 bg-linear-to-l from-panel from-20% to-transparent" aria-hidden="true"></span>
        <button type="button" class="grid w-12 shrink-0 place-items-center text-fg-3 hover:text-fg" @click="drawer = false; $dispatch('open-settings', 'integrations?add=1')" aria-label="Add a calendar" title="Add a calendar"><x-icon name="plus" :size="20" class="rounded-full ring-[1.5px] ring-current" /></button>
    </div>

    <template x-for="s in sources || []" :key="s.id">
        <section x-show="tab === s.id" role="tabpanel" class="flex-1 min-h-0 flex flex-col" :data-route="s.color">
            <div class="px-5 pt-4 pb-3 flex items-center gap-2">
                <div class="min-w-0">
                    <p class="font-semibold truncate" x-text="s.name"></p>
                    <p class="text-[12px] text-fg-3 truncate" x-text="'Auto-syncs every ' + (s.sync_minutes >= 60 ? '1 hour' : s.sync_minutes + ' min') + ' · Synced ' + ago(s.synced_at)" :title="s.host"></p>
                </div>
                <button type="button" class="btn btn-sm ml-auto" :disabled="syncing" @click="sync(s)"><x-icon name="refresh-cw" :size="14" x-bind:class="syncing && 'animate-spin'" />Sync</button>
            </div>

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
                                {{-- 2026-11-19: sự kiện ẩn vẫn ở danh sách, chỉ mờ đi và nút mắt gạch (không còn "Show hidden", "· Hidden") --}}
                                <li class="group flex items-start gap-2 rounded-md px-2 py-1.5 border-t border-line first-of-type:border-t-0 row-hover">
                                    <div class="min-w-0 flex-1 flex items-baseline gap-1.5 pt-1 text-[13px] leading-snug" :class="e.hidden && 'opacity-45'">
                                        <span class="text-fg-3 font-mono text-[12px] num shrink-0 font-medium" x-text="e.time"></span>
                                        <span class="text-fg-3 shrink-0">–</span>
                                        <span class="font-medium text-fg [overflow-wrap:anywhere]" x-text="e.title"></span>
                                    </div>
                                    {{-- UC13.03: sự kiện của nguồn Task thành việc được, nguồn Event thì không (2026-11-19); một sự kiện tối đa một việc (BR13.03); đã có việc thì + mở việc đó --}}
                                    <button type="button" x-show="s.kind === 'task' || e.task" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="convert(e)"
                                            :aria-label="(e.task ? 'Open the task made from ' : 'Make a task of ') + e.title" :title="e.task ? 'Already a task: open it' : 'Make it a task in My tasks'">
                                        <x-icon name="plus" :size="15" /></button>
                                    <button type="button" class="btn btn-quiet btn-icon btn-sm shrink-0" @click="hide(e, !e.hidden)" :aria-pressed="e.hidden"
                                            :aria-label="(e.hidden ? 'Unhide ' : 'Hide ') + e.title" :title="e.hidden ? 'Hidden from Planner and Schedule: show it again' : 'Hide it from Planner and Schedule'">
                                        <x-icon name="eye" :size="15" x-show="!e.hidden" /><x-icon name="eye-off" :size="15" x-show="e.hidden" /></button>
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
