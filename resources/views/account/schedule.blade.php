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
    <form class="px-6 py-5 max-w-[680px] flex flex-col gap-5" @submit.prevent
          x-data="{ days: @js($days), start: @js($start), end: @js($end), err: @js($hourErr),
                    {{-- 2026-11-29: lưu ngay khi đổi, như các mục khác (không nút Save) --}}
                    async save() {
                        if (this.bad) return;
                        const hours = Object.fromEntries(this.days.filter((d) => d.on).map((d) => [d.d, { start: this.start, end: this.end }]));
                        try {
                            const r = await fetch('{{ url('/settings/schedule') }}', { method: 'PATCH', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content }, body: JSON.stringify({ hours }) });
                            if (r.status === 422) { this.err = Object.values((await r.json()).errors || {})[0]?.[0] || 'Check these hours.'; return }
                            if (!r.ok) throw new Error();
                            this.err = '';
                            $dispatch('app-toast', 'Saved');
                        } catch { $dispatch('app-toast', { kind: 'error', text: 'Could not save. Try again.' }) }
                    },
                    mins(x) { const [h, m] = (x || '00:00').split(':').map(Number); return h * 60 + m },
                    get dayLen() { return Math.max(0, this.mins(this.end) - this.mins(this.start)) },
                    fmt(m) { return Math.floor(m / 60) + 'h' + (m % 60 ? ' ' + (m % 60) + 'm' : '') },
                    get week() { return this.days.filter((d) => d.on).length * this.dayLen },
                    get bad() { return this.days.some((d) => d.on) && !this.dayLen } }">
        <h2 class="text-[15px] font-semibold">Working hours</h2>

        <fieldset class="rounded-lg border border-line bg-panel p-4 flex flex-col gap-4">
            <legend class="sr-only">Working hours</legend>

            <div>
                <p class="text-[13px] text-fg-2 mb-1.5" id="p-days">Days you work</p>
                <div class="inline-flex rounded-md border border-line overflow-hidden" role="group" aria-labelledby="p-days">
                    <template x-for="d in days" :key="d.d">
                        <button type="button" class="h-9 px-3.5 text-[13px] font-semibold border-r border-line last:border-r-0" :aria-pressed="d.on"
                                :class="d.on ? 'bg-accent-soft text-accent-text' : 'text-fg-3 hover:bg-hover'" @click="d.on = !d.on; save()" x-text="d.name.slice(0, 3)" :title="d.name + (d.on ? ': working day' : ': day off')"></button>
                    </template>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="p-work-start" class="block text-[13px] text-fg-2 mb-1">Work Day Start *</label>
                    <input id="p-work-start" class="input w-full num" type="time" step="900" x-model="start" @input="err = ''" @change="save()">
                </div>
                <div>
                    <label for="p-work-end" class="block text-[13px] text-fg-2 mb-1">Work Day End *</label>
                    <input id="p-work-end" class="input w-full num" type="time" step="900" x-model="end" @input="err = ''" @change="save()">
                </div>
            </div>

            <p class="text-[13px]" :class="err || bad ? 'text-danger font-semibold' : 'text-fg-2'"
               x-text="err || (bad ? 'End must be after start' : fmt(dayLen) + ' per working day · ' + fmt(week) + ' available per week')"></p>
        </fieldset>
    </form>
    <div class="flex max-w-[680px] flex-col gap-4 px-6 pb-8">
        {{-- 2026-11-29, BR09.09: link iCal của lịch kế hoạch (người dùng chuyển từ Integrations sang Schedule) (khối giờ, việc định làm trong ngày); Reset thu hồi link cũ ngay --}}
        @php
            $planToken = auth()->user()->calendar_token;
            $planUrl = $planToken ? route('plan-feed', ['user' => auth()->id(), 'token' => $planToken]) : null;
        @endphp
        <h2 class="text-[15px] font-semibold">Subscribe to your plan in a calendar app</h2>
        <div class="flex flex-col gap-3 rounded-md border border-line px-4 py-3">
            @if ($planToken)
                <div class="flex items-center gap-2" x-data>
                    <label class="sr-only" for="plan-link">Calendar link</label>
                    <input id="plan-link" type="text" readonly value="{{ $planUrl }}" x-ref="link" class="input h-8 min-w-0 flex-1 text-[12px]" @focus="$el.select()">
                    <x-btn type="button" @click="navigator.clipboard?.writeText($refs.link.value).then(() => $dispatch('app-toast', 'Link copied'), () => $dispatch('app-toast', 'Could not copy the link'))"><x-icon name="copy" :size="14" />Copy</x-btn>
                </div>
            @endif
            <div class="flex items-center gap-4">
                <p class="min-w-0 flex-1 text-[12px] text-fg-3">Anyone with the link can see your planned tasks.</p>
                <form method="POST" action="{{ route('plan-feed.regenerate') }}" @if ($planToken) x-data @submit="confirm('Reset the link? The old one stops working right away, and calendar apps that use it must subscribe to the new one.') || $event.preventDefault()" @endif>
                    @csrf
                    <x-btn type="submit" :variant="$planToken ? null : 'primary'">{{ $planToken ? 'Reset link' : 'Create link' }}</x-btn>
                </form>
            </div>
        </div>
    </div>
</x-app-shell>
