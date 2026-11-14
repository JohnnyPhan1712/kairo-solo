{{-- Settings → Notifications (UC34, FR36). Chép từ mockup/reminders; công tắc lưu ngay (UC34 bước 3) nên không có nút Save. --}}
@php
    // [khóa, nhãn, mốc trong ví dụ]
    $stages = [
        ['day', '1 day before', 'day_before'],
        ['hour', '1 hour before', 'hour_before'],
        ['at', 'When it is due', 'at_due'],
        ['overdue', 'When it is overdue (1 day after)', 'overdue'],
    ];
    $start = $user->workingHours->firstWhere('weekday', now()->tz($user->timezone)->dayOfWeek)?->start_time;
@endphp
<x-app-shell title="Notifications" active="settings">
    <x-settings-tabs active="reminders" />
    <x-page-head title="Notifications" sub="Emails go to {{ $user->email }}, and only during your working hours." />
    <div class="px-6 pb-8 max-w-[640px] flex flex-col gap-6"
         x-data="notificationSettings(@js($settings['due'] + ['daily' => $settings['daily'], 'mentions' => $settings['mentions'], 'unblocked' => $settings['unblocked']]), @js($user->email))">

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-3">
            <legend class="sr-only">Due date reminders</legend>
            <div>
                <p class="font-semibold">Due date reminders</p>
                <p class="text-[12px] text-fg-3 mt-0.5">For your open tasks with a due date. One setting for all tasks; tasks do not have their own reminder.</p>
            </div>
            <ul class="flex flex-col gap-2.5">
                @foreach ($stages as [$k, $label, $stage])
                    <li>
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" class="check mt-0.5" :checked="s.{{ $k }}" @change="save('{{ $k }}', $event.target.checked)">
                            <span>
                                <span class="block text-[13px] font-semibold">{{ $label }}</span>
                                <span class="block text-[12px] text-fg-3 mt-0.5" x-show="s.{{ $k }}">
                                    @isset($example['sent'][$stage])
                                        Example, due {{ $example['due'] }}: sent {{ $example['sent'][$stage] }}
                                    @else
                                        Example, due {{ $example['due'] }}: not sent for a due date with no time
                                    @endisset
                                </span>
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
            <p class="text-[12px] text-fg-3">A reminder before the due time that falls outside your working hours is sent earlier, at the end of your last working hours, so it never arrives after the task is due. A due date with no time counts as the start of your working hours that day; “1 hour before” is skipped for it.</p>
        </fieldset>

        {{-- FR36, BR37: two switches, no pause and no frequency to pick --}}
        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Other emails</legend>
            <label class="flex items-start gap-3 cursor-pointer">
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">Your day, every morning</span>
                    <span class="block text-[12px] text-fg-3 mt-0.5">At the start of your working hours{{ $start ? ' ('.substr($start, 0, 5).' today)' : '' }}: today's events and time blocks, what is due or overdue, new Inbox items, mentions and replies, and tasks you assigned that are still pending after 2 days. Not sent when there is nothing.</span>
                </span>
                <input type="checkbox" role="switch" class="switch mt-1" :checked="s.daily" @change="save('daily', $event.target.checked)" aria-label="Your day email">
            </label>
            <label class="flex items-start gap-3 cursor-pointer border-t border-line pt-4">
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">Mentions and replies</span>
                    <span class="block text-[12px] text-fg-3 mt-0.5">When someone @mentions you or replies to a task or message you take part in. Gathered into one email at most every 2 hours; what the morning email already had is not sent again.</span>
                </span>
                <input type="checkbox" role="switch" class="switch mt-1" :checked="s.mentions" @change="save('mentions', $event.target.checked)" aria-label="Mentions and replies email">
            </label>
            {{-- Đợt 16 --}}
            <label class="flex items-start gap-3 cursor-pointer border-t border-line pt-4">
                <span class="min-w-0 flex-1">
                    <span class="block font-semibold">A task you wait on is done</span>
                    <span class="block text-[12px] text-fg-3 mt-0.5">When the last task yours is waiting on gets completed, so you know you can start. Sent right away, not when you completed it yourself.</span>
                </span>
                <input type="checkbox" role="switch" class="switch mt-1" :checked="s.unblocked" @change="save('unblocked', $event.target.checked)" aria-label="Task you wait on is done email">
            </label>
        </fieldset>

        <section aria-label="How notifications work" class="text-[13px] text-fg-2 flex flex-col gap-1.5 max-w-[60ch]">
            <h2 class="text-[13px] font-semibold text-fg">How it works</h2>
            <ul class="list-disc pl-5 flex flex-col gap-1">
                <li>Reminders and summaries only go out during your <a class="underline underline-offset-2" href="{{ route('profile.edit') }}">working hours</a>, never on a day off.</li>
                <li>Whatever waits outside them arrives as one email when your next working hours start, not one email each.</li>
                <li>Completing a task or removing its due date cancels the reminders it still had; moving the due date moves them.</li>
                <li>Emails go out within a minute of their time. They are not instant.</li>
            </ul>
        </section>

        <div>
            <x-btn icon="mail" x-bind:disabled="sending" @click="test()"><span x-text="sending ? 'Sending…' : 'Send a test email'"></span></x-btn>
        </div>
    </div>
</x-app-shell>
