@php
    use App\Support\MockData;
    $u = MockData::user();
    // Monday first; `d` is the getDay() number the hours are keyed by.
    $days = collect([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'])
        ->map(fn ($name, $d) => ['d' => $d, 'name' => $name, 'on' => (bool) $u['hours'][$d], 's' => $u['hours'][$d][0] ?? '08:00', 'e' => $u['hours'][$d][1] ?? '17:00'])->values();
    $firstOn = $days->firstWhere('on', true) ?? $days->first();
    $start = $firstOn['s'] ?? '08:00';
    $end = $firstOn['e'] ?? '17:00';
@endphp
<x-shell title="Profile and hours" active="settings">
    <x-settings-tabs active="profile" />
    <x-page-head title="Profile and working hours" sub="Your working hours decide how much time Schedule has each day, and when notifications reach you." />
    <form onsubmit="return false" class="px-6 pb-8 max-w-[640px] flex flex-col gap-5"
          x-data="{ days: @js($days), start: @js($start), end: @js($end),
                    mins(x) { const [h, m] = (x || '00:00').split(':').map(Number); return h * 60 + m },
                    get dayLen() { return Math.max(0, this.mins(this.end) - this.mins(this.start)) },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.filter((d) => d.on).length * this.dayLen },
                    get bad() { return this.days.some((d) => d.on) && !this.dayLen } }">
        <x-field label="Name" for="p-name"><input id="p-name" class="input" value="{{ $u['name'] }}"></x-field>
        <x-field label="Email" for="p-email" hint="Used to sign in and to be invited to projects."><input id="p-email" class="input" type="email" value="{{ $u['email'] }}"></x-field>
        <x-field label="Time zone" for="p-tz" hint="Calendar events, time blocks and working hours are in this zone."><select id="p-tz" class="input"><option selected>Asia/Ho_Chi_Minh (UTC+7)</option><option>Asia/Bangkok (UTC+7)</option><option>Europe/London (UTC+0)</option></select></x-field>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Working hours</legend>
            <div>
                <p class="font-semibold">Working hours</p>
                <p class="text-[12px] text-fg-3 mt-0.5">Schedule measures “Planned / Available”, draws Work Start and Work End lines, and flows planned tasks inside these hours.</p>
            </div>

            <div>
                <p class="text-[13px] text-fg-2 mb-1.5" id="p-days">Days you work</p>
                <div class="inline-flex rounded-md border border-line overflow-hidden" role="group" aria-labelledby="p-days">
                    <template x-for="d in days" :key="d.d">
                        <button type="button" class="h-9 px-3.5 text-[13px] font-semibold border-r border-line last:border-r-0" :aria-pressed="d.on"
                                :class="d.on ? 'bg-accent-soft text-accent-text' : 'text-fg-3 hover:bg-hover'" @click="d.on = !d.on" x-text="d.name.slice(0, 3)" :title="d.name + (d.on ? ': working day' : ': day off')"></button>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="m-work-start" class="block text-[13px] text-fg-2 mb-1">Work Day Start *</label>
                    <input id="m-work-start" class="input w-full num" type="time" step="900" x-model="start">
                    <p class="text-[11px] text-fg-3 mt-1">e.g. 08:00</p>
                </div>
                <div>
                    <label for="m-work-end" class="block text-[13px] text-fg-2 mb-1">Work Day End *</label>
                    <input id="m-work-end" class="input w-full num" type="time" step="900" x-model="end">
                    <p class="text-[11px] text-fg-3 mt-1">e.g. 17:00</p>
                </div>
            </div>

            <p class="text-[13px]" :class="bad ? 'text-danger font-semibold' : 'text-fg-2'"
               x-text="bad ? 'End must be after start' : fmt(dayLen) + ' per working day · ' + fmt(week) + ' available per week'"></p>
        </fieldset>
        <div class="flex items-center gap-2 pt-2">
            <x-btn variant="primary" type="submit" x-bind:disabled="bad" @click="$dispatch('app-toast', 'Working hours saved')">Save changes</x-btn><x-btn variant="quiet">Cancel</x-btn>
        </div>
    </form>
</x-shell>
