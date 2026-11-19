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
@endphp
{{-- Settings › Schedule (hộp Settings, Đợt 26): giờ làm việc từng ngày, chuyển từ Profile.
     Chỉ phục vụ Schedule/Planner; lịch không làm phiền của email là Do not disturb riêng. --}}
<x-app-shell title="Schedule hours" active="settings">
    <x-settings-tabs active="schedule" />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <form method="POST" action="{{ url('/settings/schedule') }}" class="px-6 py-5 max-w-[640px] flex flex-col gap-5"
          x-data="{ days: @js($days), start: @js($start), end: @js($end), err: @js($hourErr),
                    mins(x) { const [h, m] = (x || '00:00').split(':').map(Number); return h * 60 + m },
                    get dayLen() { return Math.max(0, this.mins(this.end) - this.mins(this.start)) },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.filter((d) => d.on).length * this.dayLen },
                    get bad() { return this.days.some((d) => d.on) && !this.dayLen } }">
        @csrf
        @method('PATCH')
        <div>
            <h2 class="text-[15px] font-semibold">Working hours</h2>
            <p class="text-[12px] text-fg-3 mt-0.5">Schedule and Planner use these hours for Planned / Available and the Work start and end lines.</p>
        </div>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Working hours</legend>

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
                </div>
                <div>
                    <label for="p-work-end" class="block text-[13px] text-fg-2 mb-1">Work Day End *</label>
                    <input id="p-work-end" class="input w-full num" type="time" step="900" x-model="end" @input="err = ''">
                </div>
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

        <div class="flex items-center gap-2 pt-2">
            <x-btn variant="primary" type="submit" x-bind:disabled="bad">Save</x-btn>
        </div>
    </form>
</x-app-shell>
