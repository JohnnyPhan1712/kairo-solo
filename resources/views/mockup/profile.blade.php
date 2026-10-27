@php
    use App\Support\MockData;
    $u = MockData::user();
    // Monday first; `d` is the getDay() number the hours are keyed by.
    $days = collect([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'])
        ->map(fn ($name, $d) => ['d' => $d, 'name' => $name, 'on' => (bool) $u['hours'][$d], 's' => $u['hours'][$d][0] ?? '08:00', 'e' => $u['hours'][$d][1] ?? '17:00'])->values();
@endphp
<x-shell title="Profile and hours" active="settings">
    <x-settings-tabs active="profile" />
    <x-page-head title="Profile and working hours" sub="Your working hours decide how much time Schedule has each day, and when notifications reach you." />
    <form onsubmit="return false" class="px-6 pb-8 max-w-[640px] flex flex-col gap-5"
          x-data="{ days: @js($days), mins(x) { const [h, m] = x.split(':').map(Number); return h * 60 + m },
                    len(d) { return d.on ? Math.max(0, this.mins(d.e) - this.mins(d.s)) : 0 },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.reduce((a, d) => a + this.len(d), 0) },
                    get bad() { return this.days.some((d) => d.on && !this.len(d)) } }">
        <x-field label="Name" for="p-name"><input id="p-name" class="input" value="{{ $u['name'] }}"></x-field>
        <x-field label="Email" for="p-email" hint="Used to sign in and to be invited to projects."><input id="p-email" class="input" type="email" value="{{ $u['email'] }}"></x-field>
        <x-field label="Time zone" for="p-tz" hint="Calendar events, time blocks and working hours are in this zone."><select id="p-tz" class="input"><option selected>Asia/Ho_Chi_Minh (UTC+7)</option><option>Asia/Bangkok (UTC+7)</option><option>Europe/London (UTC+0)</option></select></x-field>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Working hours</legend>
            <div>
                <p class="font-semibold">Working hours</p>
                <p class="text-[12px] text-fg-3 mt-0.5">Schedule measures “Planned / Available” and finds free slots inside these hours. Notifications only go out during them; anything that comes up outside them waits until your next working hours start.</p>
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

            <ul class="flex flex-col gap-2" aria-label="Hours per day">
                <template x-for="d in days" :key="d.d">
                    <li class="flex items-center gap-3 h-9">
                        <span class="w-24 text-[13px]" :class="d.on ? 'font-semibold' : 'text-fg-3'" x-text="d.name"></span>
                        <template x-if="d.on">
                            <div class="flex items-center gap-3">
                                <input class="input w-28 num" type="time" step="900" x-model="d.s" :aria-label="d.name + ' start'">
                                <span class="text-fg-3">to</span>
                                <input class="input w-28 num" type="time" step="900" x-model="d.e" :aria-label="d.name + ' end'">
                                <span class="num text-[13px]" :class="len(d) ? 'text-fg-2' : 'text-danger font-semibold'" x-text="len(d) ? fmt(len(d)) : 'End must be after start'"></span>
                            </div>
                        </template>
                        <span x-show="!d.on" class="text-[13px] text-fg-3">Day off. Nothing is planned and no notifications are sent.</span>
                    </li>
                </template>
            </ul>
            <p class="text-[13px] text-fg-2"><span class="num font-semibold" x-text="fmt(week)"></span> available per week</p>
        </fieldset>
        <div class="flex items-center gap-2 pt-2">
            <x-btn variant="primary" type="submit" x-bind:disabled="bad" @click="$dispatch('app-toast', 'Working hours saved')">Save changes</x-btn><x-btn variant="quiet">Cancel</x-btn>
        </div>
    </form>
</x-shell>
