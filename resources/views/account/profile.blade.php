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
    $firstOn = $days->firstWhere('on', true) ?? $days->first();
    $start = $firstOn['s'] ?? '08:00';
    $end = $firstOn['e'] ?? '17:00';
    $hourErr = collect($days)->pluck('error')->filter()->first();
    $tz = old('timezone', $user->timezone);
    // Đợt 21: giờ nghỉ trưa như SP (mặc định tắt, 13:00–14:00)
    $lunchOn = $errors->any() ? (bool) old('lunch') : (bool) $user->lunch_start;
    $lunchStart = old('lunch_start', $user->lunch_start ?? '13:00');
    $lunchEnd = old('lunch_end', $user->lunch_end ?? '14:00');
@endphp
<x-app-shell title="Profile and hours" active="settings">
    <x-settings-tabs active="profile" />
    <x-page-head title="Profile and working hours" sub="Your working hours decide how much time Schedule has each day, and when notifications reach you." />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <form method="POST" action="{{ route('profile.update') }}" class="px-6 pb-8 max-w-[640px] flex flex-col gap-5"
          x-data="{ days: @js($days), start: @js($start), end: @js($end), err: @js($hourErr), lunch: @js($lunchOn), ls: @js($lunchStart), le: @js($lunchEnd),
                    mins(x) { const [h, m] = (x || '00:00').split(':').map(Number); return h * 60 + m },
                    get dayLen() { return Math.max(0, this.mins(this.end) - this.mins(this.start) - (this.lunch ? Math.max(0, Math.min(this.mins(this.le), this.mins(this.end)) - Math.max(this.mins(this.ls), this.mins(this.start))) : 0)) },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.filter((d) => d.on).length * this.dayLen },
                    get bad() { return this.days.some((d) => d.on) && !this.dayLen } }">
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
                    <label for="p-work-start" class="block text-[13px] text-fg-2 mb-1">Work Day Start *</label>
                    <input id="p-work-start" class="input w-full num" type="time" step="900" x-model="start" @input="err = ''">
                    <p class="text-[11px] text-fg-3 mt-1">e.g. 08:00</p>
                </div>
                <div>
                    <label for="p-work-end" class="block text-[13px] text-fg-2 mb-1">Work Day End *</label>
                    <input id="p-work-end" class="input w-full num" type="time" step="900" x-model="end" @input="err = ''">
                    <p class="text-[11px] text-fg-3 mt-1">e.g. 17:00</p>
                </div>
            </div>

            {{-- Đợt 21: giờ nghỉ trưa như SP (Enable lunch break, Lunch break start, Lunch break end) --}}
            <div class="flex flex-col gap-3">
                <label class="inline-flex items-center gap-2 text-[13px] text-fg-2"><input type="checkbox" name="lunch" value="1" x-model="lunch">Enable lunch break</label>
                <div x-show="lunch" class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="p-lunch-start" class="block text-[13px] text-fg-2 mb-1">Lunch break start</label>
                        <input id="p-lunch-start" name="lunch_start" class="input w-full num" type="time" step="900" x-model="ls" :disabled="!lunch">
                        <p class="text-[11px] text-fg-3 mt-1">e.g. 13:00</p>
                    </div>
                    <div>
                        <label for="p-lunch-end" class="block text-[13px] text-fg-2 mb-1">Lunch break end</label>
                        <input id="p-lunch-end" name="lunch_end" class="input w-full num" type="time" step="900" x-model="le" :disabled="!lunch">
                        <p class="text-[11px] text-fg-3 mt-1">e.g. 14:00</p>
                    </div>
                </div>
                @if ($errors->first('lunch_start') ?: $errors->first('lunch_end'))
                    <p class="text-[13px] font-semibold text-danger">{{ $errors->first('lunch_start') ?: $errors->first('lunch_end') }}</p>
                @endif
            </div>

            <div class="hidden">
                <template x-for="d in days" :key="'h' + d.d">
                    <template x-if="d.on">
                        <span>
                            <input type="hidden" :name="`hours[${d.d}][start]`" :value="start">
                            <input type="hidden" :name="`hours[${d.d}][end]`" :value="end">
                        </span>
                    </template>
                </template>
            </div>

            <p class="text-[13px]" :class="err || bad ? 'text-danger font-semibold' : 'text-fg-2'"
               x-text="err || (bad ? 'End must be after start' : fmt(dayLen) + ' per working day · ' + fmt(week) + ' available per week')"></p>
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
