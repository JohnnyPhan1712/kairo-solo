@php
    // Thứ Hai trước; d là weekday (0 là Chủ nhật). Lưu lỗi thì giữ dữ liệu vừa nhập.
    $old = $errors->any() ? old('hours', []) : null;
    $days = collect([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 0 => 'Sunday'])
        ->map(fn ($name, $d) => [
            'd' => $d,
            'name' => $name,
            'on' => $old !== null ? isset($old[$d]) : $hours->has($d),
            's' => $old[$d]['start'] ?? substr($hours[$d]->start_time ?? '08:00', 0, 5),
            'e' => $old[$d]['end'] ?? substr($hours[$d]->end_time ?? '17:00', 0, 5),
            'error' => $errors->first("hours.$d.start") ?: $errors->first("hours.$d.end"),
        ])->values();
    $tz = old('timezone', $user->timezone);
@endphp
<x-app-shell title="Profile and hours" active="settings">
    <x-settings-tabs active="profile" />
    <x-page-head title="Profile and working hours" sub="Your working hours decide how much time Schedule has each day, and when notifications reach you." />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <form method="POST" action="{{ route('profile.update') }}" class="px-6 pb-8 max-w-[640px] flex flex-col gap-5"
          x-data="{ days: @js($days), mins(x) { const [h, m] = x.split(':').map(Number); return h * 60 + m },
                    len(d) { return d.on ? Math.max(0, this.mins(d.e) - this.mins(d.s)) : 0 },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.reduce((a, d) => a + this.len(d), 0) },
                    get bad() { return this.days.some((d) => d.on && !this.len(d)) } }">
        @csrf
        @method('PATCH')
        <x-field label="Name" for="p-name" :error="$errors->first('name')">
            <input id="p-name" name="name" class="input" value="{{ old('name', $user->name) }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Email" for="p-email" hint="Used to sign in and to be invited to projects." :error="$errors->first('email')">
            <input id="p-email" name="email" class="input" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
        </x-field>
        <x-field label="Time zone" for="p-tz" hint="Calendar events, time blocks and working hours are in this zone." :error="$errors->first('timezone')">
            <select id="p-tz" name="timezone" class="input">
                @foreach (timezone_identifiers_list() as $zone)
                    <option value="{{ $zone }}" @selected($zone === $tz)>{{ $zone }} (UTC{{ now($zone)->format('P') }})</option>
                @endforeach
            </select>
        </x-field>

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
                    <li class="flex items-center gap-3 min-h-9">
                        <span class="w-24 text-[13px]" :class="d.on ? 'font-semibold' : 'text-fg-3'" x-text="d.name"></span>
                        <template x-if="d.on">
                            <div class="flex items-center gap-3">
                                <input class="input w-28 num" type="time" step="900" x-model="d.s" :name="`hours[${d.d}][start]`" :aria-label="d.name + ' start'" @input="d.error = ''">
                                <span class="text-fg-3">to</span>
                                <input class="input w-28 num" type="time" step="900" x-model="d.e" :name="`hours[${d.d}][end]`" :aria-label="d.name + ' end'" @input="d.error = ''">
                                <span class="num text-[13px]" :class="d.error || !len(d) ? 'text-danger font-semibold' : 'text-fg-2'"
                                      x-text="d.error || (len(d) ? fmt(len(d)) : 'End must be after start')"></span>
                            </div>
                        </template>
                        <span x-show="!d.on" class="text-[13px] text-fg-3">Day off. Nothing is planned and no notifications are sent.</span>
                    </li>
                </template>
            </ul>
            <p class="text-[13px] text-fg-2"><span class="num font-semibold" x-text="fmt(week)"></span> available per week</p>
        </fieldset>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Password</legend>
            <div>
                <p class="font-semibold">Password</p>
                <p class="text-[12px] text-fg-3 mt-0.5">Leave blank to keep your current password.</p>
            </div>
            <x-field label="Current password" for="p-cur" :error="$errors->first('current_password')">
                <input id="p-cur" name="current_password" class="input" type="password" autocomplete="current-password" @error('current_password') aria-invalid="true" @enderror>
            </x-field>
            <x-field label="New password" for="p-new" hint="At least 8 characters." :error="$errors->first('password')">
                <input id="p-new" name="password" class="input" type="password" autocomplete="new-password" @error('password') aria-invalid="true" @enderror>
            </x-field>
            <x-field label="Confirm new password" for="p-new2">
                <input id="p-new2" name="password_confirmation" class="input" type="password" autocomplete="new-password">
            </x-field>
        </fieldset>

        <div class="flex items-center gap-2 pt-2">
            <x-btn variant="primary" type="submit" x-bind:disabled="bad">Save changes</x-btn>
            <a href="{{ route('profile.edit') }}" class="btn btn-quiet">Cancel</a>
        </div>
    </form>
</x-app-shell>
