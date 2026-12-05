{{-- Settings → Notifications (UC12.01, FR36). Công tắc lưu ngay (UC12.01 bước 3) nên không có nút Save.
     Đợt 26 như Asana: Browser notifications; Email notifications chia nhóm Updates on your work / Communication / Summaries,
     nhãn ngắn không mô tả; 2026-11-29: các thẻ đóng sẵn như Asana; Do not disturb có Pause và lịch riêng (khung giờ + ngày nghỉ). Giờ làm việc nay ở Settings › Schedule. --}}
@php
    $stages = [['remind_week_before', '7 days before'], ['remind_day_before', '1 day before'], ['remind_hour_before', '1 hour before'], ['remind_at_due', 'When due']];
    $groups = [
        'Updates on your work' => [
            ['email_assigned', 'When work is assigned to you'],
            ['reminders', 'Due date reminders'],
            ['notify_unblocked', 'When work you are waiting on is done'],
            ['email_completed', 'When work you assigned is completed'],
        ],
        'Communication' => [
            ['mention_digest', 'Someone mentions @' . $user->name],
            ['email_comments', 'When comments or messages are posted'],
        ],
        'Summaries' => [
            ['daily_digest', 'Your day, every morning'],
            ['day_review', 'Start-of-day review'],
            ['weekly_overdue', 'Weekly overdue tasks'],
        ],
    ];
    $times = collect(range(0, 47))->map(fn ($i) => sprintf('%02d:%02d', intdiv($i, 2), $i % 2 * 30));
    $box = 'rounded-lg border border-line bg-panel';
@endphp
<x-app-shell title="Notifications" active="settings">
    <x-settings-tabs active="reminders" />
    <div class="px-6 py-5 max-w-[680px] flex flex-col gap-4" x-data="notificationSettings(@js($settings), @js($user->email))">

        {{-- Browser notifications (Asana): chỉ khi đang mở Kairo, báo việc mới vào Inbox --}}
        <section class="{{ $box }} flex items-center gap-4 p-4">
            <x-icon name="bell" :size="22" class="shrink-0 text-fg-3" />
            <div class="min-w-0 flex-1">
                <h2 class="font-semibold">Browser notifications</h2>
                <p class="mt-0.5 text-[12px] text-fg-3" x-text="perm === 'denied' ? 'Blocked in this browser. Allow notifications for this site in the browser settings.' : 'Get notified about new Inbox items while Kairo is open.'"></p>
            </div>
            <button type="button" class="btn" x-show="!s.browser_notify || perm !== 'granted'" @click="allowBrowser()" :disabled="perm === 'denied'">Allow</button>
            <input type="checkbox" role="switch" class="switch" x-show="s.browser_notify && perm === 'granted'" x-cloak :checked="s.browser_notify" @change="save('browser_notify', $event.target.checked)" aria-label="Browser notifications">
        </section>

        <details class="group {{ $box }}">
            <summary class="flex cursor-pointer list-none items-center gap-4 p-4">
                <x-icon name="mail" :size="22" class="shrink-0 text-fg-3" />
                <span class="min-w-0 flex-1 font-semibold">Email notifications</span>
                <x-icon name="chevron-down" :size="16" class="text-fg-3 transition-transform group-open:rotate-180" />
            </summary>
            <div class="flex flex-col gap-5 border-t border-line p-4">
                @foreach ($groups as $heading => $rows)
                    <fieldset class="flex flex-col gap-2.5">
                        <legend class="mb-2 text-[13px] font-semibold text-fg-2">{{ $heading }}</legend>
                        @foreach ($rows as [$k, $label])
                            @if ($k === 'reminders')
                                {{-- Nhắc hạn: bốn mốc trên một dòng --}}
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px]">
                                    <span class="w-full pl-7">{{ $label }}</span>
                                    @foreach ($stages as [$sk, $sl])
                                        <label class="flex cursor-pointer items-center gap-2 first-of-type:pl-7"><input type="checkbox" class="check" :checked="s.{{ $sk }}" @change="save('{{ $sk }}', $event.target.checked)">{{ $sl }}</label>
                                    @endforeach
                                </div>
                            @else
                                <label class="flex cursor-pointer items-center gap-3 text-[13px]"><input type="checkbox" class="check" :checked="s.{{ $k }}" @change="save('{{ $k }}', $event.target.checked)">{{ $label }}</label>
                            @endif
                        @endforeach
                    </fieldset>
                @endforeach
                <div class="flex flex-wrap items-center gap-3 border-t border-line pt-4 text-[12px] text-fg-3">
                    <span class="min-w-0 flex-1"><span class="block font-semibold text-fg-2">Preferred notification email</span>{{ $user->email }}</span>
                    <x-btn size="sm" icon="mail" x-bind:disabled="sending" @click="test()"><span x-text="sending ? 'Sending…' : 'Send a test email'"></span></x-btn>
                </div>
            </div>
        </details>

        @if (app(\App\Services\TimesheetService::class)->tracks($user))
            {{-- BR07.05: chỉ khi có dự án ghi giờ được --}}
            {{-- 2026-11-30: mỗi người chọn ngày, giờ (mặc định thứ Sáu 16:00) --}}
            <section class="{{ $box }} flex flex-col gap-3 p-4">
                <div class="flex items-center gap-4">
                    <x-icon name="clock" :size="22" class="shrink-0 text-fg-3" />
                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold">Timesheet reminder</h2>
                        <p class="mt-0.5 text-[12px] text-fg-3">In your Inbox when you have not submitted this week.</p>
                    </div>
                    <input type="checkbox" role="switch" class="switch" :checked="s.timesheet_reminder" @change="save('timesheet_reminder', $event.target.checked)" aria-label="Timesheet reminder">
                </div>
                <div x-show="s.timesheet_reminder" class="flex flex-wrap items-center gap-2 pl-[38px] text-[13px]">
                    <span>Remind me on</span>
                    <select class="input h-8 w-32" @change="save('timesheet_remind_day', +$event.target.value)" aria-label="Reminder day">
                        @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $n => $d)<option value="{{ $n }}" :selected="s.timesheet_remind_day === {{ $n }}">{{ $d }}</option>@endforeach
                    </select>
                    <span>at</span>
                    <select class="input h-8 w-24" @change="save('timesheet_remind_at', $event.target.value)" aria-label="Reminder time">
                        @foreach ($times as $t)<option value="{{ $t }}" :selected="s.timesheet_remind_at === '{{ $t }}'">{{ $t }}</option>@endforeach
                    </select>
                </div>
            </section>
        @endif

        {{-- Do not disturb (Asana): Pause notifications + Schedule (khung giờ, ngày nghỉ); áp cho email và thông báo trình duyệt --}}
        <details class="group {{ $box }}">
            <summary class="flex cursor-pointer list-none items-center gap-4 p-4">
                <x-icon name="bell-off" :size="22" class="shrink-0 text-fg-3" />
                <span class="min-w-0 flex-1 font-semibold">Do not disturb</span>
                <x-icon name="chevron-down" :size="16" class="text-fg-3 transition-transform group-open:rotate-180" />
            </summary>
            <div class="flex flex-col gap-4 border-t border-line p-4">
            <div class="flex flex-wrap items-center gap-3">
                <template x-if="!s.paused">
                    <x-popover panel-class="w-56 p-1">
                        <x-slot:trigger>
                            <button type="button" class="btn" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="bell-off" :size="15" />Pause notifications</button>
                        </x-slot:trigger>
                        <ul role="menu" aria-label="Pause notifications for">
                            @foreach ([30 => '30 minutes', 60 => '1 hour', 120 => '2 hours', 240 => '4 hours', 480 => '8 hours', 'tomorrow' => 'Until tomorrow 9 am'] as $k => $label)
                                <li><button type="button" role="menuitem" class="flex h-8 w-full items-center rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="pause(@js($k)); close()">{{ $label }}</button></li>
                            @endforeach
                        </ul>
                    </x-popover>
                </template>
                <template x-if="s.paused">
                    <p class="flex items-center gap-3 text-[13px]"><span>Paused until <span class="font-semibold" x-text="new Date(s.paused).toLocaleString('en-US', { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })"></span></span>
                        <button type="button" class="btn btn-sm" @click="pause(null)">Resume</button></p>
                </template>
            </div>
            <div class="flex flex-col gap-3 text-[13px]">
                <p class="font-semibold">Schedule</p>
                <div class="flex flex-wrap items-center gap-2">
                    <label class="flex cursor-pointer items-center gap-3"><input type="checkbox" class="check" :checked="s.quiet_on" @change="save('quiet_on', $event.target.checked)">Do not notify me from:</label>
                    @foreach (['quiet_from' => 'From', 'quiet_to' => 'To'] as $k => $aria)
                        @if ($k === 'quiet_to')<span>To:</span>@endif
                        <select class="input h-8 w-24" :disabled="!s.quiet_on" @change="save('{{ $k }}', $event.target.value)" aria-label="{{ $aria }}">
                            @foreach ($times as $t)<option value="{{ $t }}" :selected="s.{{ $k }} === '{{ $t }}'">{{ $t }}</option>@endforeach
                        </select>
                    @endforeach
                </div>
                <p>Do not disturb me on my days off</p>
                <div class="flex gap-1.5" role="group" aria-label="Days off">
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $i => $d)
                        <button type="button" class="h-8 w-11 rounded-md border border-line-strong text-[12px] hover:bg-hover" :class="s.quiet_days.includes({{ $i }}) && '!border-accent bg-accent-soft font-semibold'"
                                :aria-pressed="s.quiet_days.includes({{ $i }})" @click="day({{ $i }})">{{ $d }}</button>
                    @endforeach
                </div>
            </div>
            </div>
        </details>
    </div>
</x-app-shell>
