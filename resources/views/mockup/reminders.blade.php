@php
    use App\Support\MockData;
    $u = MockData::user();
    $r = MockData::reminders();
    $today = $u['hours'][1]; // the mockup "now" is Monday 10:42
    // Pause choices and when each ends, from the fixed "now".
    $pauses = ['h1' => ['For 1 hour', 'today at 11:42'], 'h3' => ['For 3 hours', 'today at 13:42'], 'tomorrow' => ['Until tomorrow', 'tomorrow (Tue, Oct 20) at 00:00'], 'week' => ['Until next week', 'Monday, Oct 26 at 00:00']];
    // Due date stages: key, label, hint, and when each goes out for the example task (due Thu Oct 22, 18:00).
    $stages = [
        ['day', '1 day before', 'Wed 18:00 is after work, so it goes earlier: Wed 17:00'],
        ['hour', '1 hour before', 'Thu 17:00, the end of your working hours: sent then'],
        ['at', 'When it is due', 'Thu 18:00 is after work, so it waits: Fri 08:00'],
        ['overdue', 'When it is overdue (1 day after)', 'Fri 18:00 is after work, so it waits: Sat 09:00'],
    ];
@endphp
<x-shell title="Notifications" active="settings">
    <x-settings-tabs active="reminders" />
    <x-page-head title="Notifications" sub="Emails go to {{ $u['email'] }}, and only during your working hours." />
    <form onsubmit="return false" class="px-6 pb-8 max-w-[640px] flex flex-col gap-6"
          x-data="{ due: @js($r['due']), inbox: @js($r['inbox']), every: {{ $r['every'] }}, pause: @js($r['paused']), pauses: @js($pauses),
                    get runs() { const [s, e] = @js($today).map((x) => { const [h, m] = x.split(':').map(Number); return h * 60 + m });
                                 const out = []; for (let t = s; t < e; t += this.every) out.push(String(Math.floor(t / 60)).padStart(2, '0') + ':' + String(t % 60).padStart(2, '0'));
                                 return out.join(', ') } }">

        {{-- Pause, like Asana's Do not disturb: everything is held until it ends. --}}
        <section class="rounded-lg border border-line bg-panel p-4 flex items-center gap-3" aria-label="Pause notifications">
            <x-icon name="moon" :size="20" class="shrink-0" x-bind:class="pause ? 'text-accent-text' : 'text-fg-3'" />
            <div class="min-w-0 flex-1">
                <p class="font-semibold" x-text="pause ? 'Notifications paused until ' + pauses[pause][1] : 'Notifications are on'"></p>
                <p class="text-[12px] text-fg-3 mt-0.5" x-text="pause ? 'What comes up meanwhile is sent together once the pause ends, during your working hours.' : 'Pause them for a while when you need to focus.'"></p>
            </div>
            <x-btn icon="bell" x-show="pause" @click="pause = null; $dispatch('app-toast', 'Notifications resumed')">Resume notifications</x-btn>
            <x-popover align="right" panel-class="w-48 p-1" x-show="!pause">
                <x-slot:trigger>
                    <x-btn icon="moon" @click="toggle()" x-bind:aria-expanded="open" aria-haspopup="menu">Pause notifications</x-btn>
                </x-slot:trigger>
                <ul role="menu" aria-label="Pause for">
                    @foreach ($pauses as $k => [$label])
                        <li><button type="button" role="menuitem" class="flex w-full items-center h-8 px-2.5 rounded text-left text-[13px] hover:bg-hover" @click="pause = '{{ $k }}'; close()">{{ $label }}</button></li>
                    @endforeach
                </ul>
            </x-popover>
        </section>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-3">
            <legend class="sr-only">Due date reminders</legend>
            <div>
                <p class="font-semibold">Due date reminders</p>
                <p class="text-[12px] text-fg-3 mt-0.5">For your open tasks with a due date. One setting for all tasks; tasks do not have their own reminder.</p>
            </div>
            <ul class="flex flex-col gap-2.5">
                @foreach ($stages as [$k, $label, $example])
                    <li>
                        <label class="flex items-start gap-3 cursor-pointer">
                            <input type="checkbox" class="check mt-0.5" x-model="due.{{ $k }}">
                            <span>
                                <span class="block text-[13px] font-semibold">{{ $label }}</span>
                                <span class="block text-[12px] text-fg-3 mt-0.5" x-show="due.{{ $k }}">Example, due Thu Oct 22, 18:00: {{ $example }}</span>
                            </span>
                        </label>
                    </li>
                @endforeach
            </ul>
            <p class="text-[12px] text-fg-3">A reminder before the due time that falls outside your working hours is sent earlier, at the end of your last working hours, so it never arrives after the task is due. A due date with no time counts as the start of your working hours that day; “1 hour before” is skipped for it.</p>
        </fieldset>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Summary email</legend>
            <label class="flex items-start gap-3 cursor-pointer">
                <input type="checkbox" class="check mt-0.5" x-model="inbox">
                <span>
                    <span class="block font-semibold">Email me what is new</span>
                    <span class="block text-[12px] text-fg-3 mt-0.5">One email lists what arrived since the last one: new items in your Inbox (calendar events, emails, assigned tasks), where someone @mentioned you, and new comments on tasks and messages you take part in. No email when nothing is new.</span>
                </span>
            </label>
            <x-field label="How often" for="r-every">
                <select id="r-every" class="input w-56" x-model.number="every" :disabled="!inbox">
                    @foreach ([60 => 'Every hour', 120 => 'Every 2 hours', 240 => 'Every 4 hours', 1440 => 'Once a day'] as $m => $label)<option value="{{ $m }}">{{ $label }}</option>@endforeach
                </select>
            </x-field>
            <p class="text-[13px] text-fg-2" x-text="inbox ? 'Today ({{ $today[0] }} to {{ $today[1] }}) it can go out at ' + runs + '.' : 'Off. New items only show in Inbox, comments only on their task or message.'"></p>
        </fieldset>

        <section aria-label="How notifications work" class="text-[13px] text-fg-2 flex flex-col gap-1.5 max-w-[60ch]">
            <h2 class="text-[13px] font-semibold text-fg">How it works</h2>
            <ul class="list-disc pl-5 flex flex-col gap-1">
                <li>Emails only go out during your <a class="underline underline-offset-2" href="{{ url('/mockup/profile') }}">working hours</a>, never on a day off.</li>
                <li>Whatever waits outside them arrives as one email when your next working hours start, not one email each.</li>
                <li>Completing a task or removing its due date cancels the reminders it still had; moving the due date moves them.</li>
                <li>Emails go out within a minute of their time. They are not instant.</li>
            </ul>
        </section>

        <div class="flex items-center gap-2">
            <x-btn variant="primary" type="submit" @click="$dispatch('app-toast', 'Notification settings saved')">Save changes</x-btn>
            <x-btn icon="mail" @click="$dispatch('app-toast', 'Test email sent to {{ $u['email'] }}')">Send a test email</x-btn>
        </div>
    </form>
</x-shell>
