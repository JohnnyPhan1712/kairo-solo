{{-- Đợt 22: popup bắt đầu ngày, tham khảo "Task Reminders" của SP (chuông, nhóm có icon, mỗi dòng giờ nhỏ + tên + nơi
     chứa, nút bên phải). Hiện một lần mỗi ngày (DayReviewService::claim). Alpine:
     modules/day-review.js. --}}
@php
    $groupMeta = [
        'today' => ['Today', 'sun'],
        'missed' => ['Missed', 'calendar-x'],
        'soon' => ['Due soon', 'flag'],
        'inbox' => ['Inbox', 'inbox'],
    ];
    $act = 'btn btn-quiet btn-icon btn-sm';
@endphp
<div x-data="dayReview(@js($review))" x-show="open" x-cloak class="fixed inset-0 z-[60] grid place-items-center bg-black/55 p-4" @keydown.escape.stop="close()" @mousedown.self="close()">
    <section class="panel-slide flex max-h-[85vh] w-full max-w-[720px] flex-col rounded-lg border border-line-strong bg-panel shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" role="dialog" aria-modal="true" aria-labelledby="day-review-title">
        <header class="flex h-14 shrink-0 items-center gap-2.5 border-b border-line px-5">
            <x-icon name="bell" :size="18" />
            <h2 id="day-review-title" class="text-[16px] font-semibold">Your day</h2>
            <span class="text-[13px] text-fg-3" x-text="dateLabel"></span>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="close()" aria-label="Close"><x-icon name="x" :size="16" /></button>
        </header>
        <div class="min-h-0 flex-1 overflow-auto px-5 py-3">
            @foreach ($groupMeta as $key => [$label, $icon])
                <section x-show="rows('{{ $key }}').length" class="py-2" aria-label="{{ $label }}">
                    <h3 class="mb-1 flex items-center gap-1.5 text-[14px] font-semibold"><x-icon :name="$icon" :size="15" class="text-fg-3" />{{ $label }}
                        <span class="num text-[12px] font-normal text-fg-3" x-text="rows('{{ $key }}').length"></span></h3>
                    <ul>
                        <template x-for="r in shown('{{ $key }}')" :key="r.id">
                            <li class="flex items-center gap-3 border-b border-line py-2 last:border-b-0">
                                <a :href="'/my-tasks?task=' + r.id" class="min-w-0 flex-1 rounded px-1 hover:bg-hover">
                                    <span x-show="r.when" class="block text-[11px] text-fg-3 num" x-text="r.when"></span>
                                    <span class="block truncate text-[14px]" x-text="r.title"></span>
                                    <span class="block truncate text-[12px] text-fg-3" x-text="r.place"></span>
                                </a>
                                <div class="flex shrink-0 items-center gap-0.5">
                                    @if ($key === 'inbox')
                                        <x-btn size="sm" x-text="r.action === 'accept' ? 'Accept' : 'Convert to task'" @click="status(r, '{{ $key }}', r.action)"></x-btn>
                                    @else
                                        <button type="button" class="{{ $act }} hover:text-ok" @click="status(r, '{{ $key }}', 'complete')" title="Mark as done" :aria-label="'Mark as done: ' + r.title"><x-icon name="check" :size="17" /></button>
                                        <template x-if="r.plan">
                                            <x-popover align="right" panel-class="w-52 p-1">
                                                <x-slot:trigger>
                                                    <button type="button" class="{{ $act }}" @click="toggle()" :aria-expanded="open" title="Snooze: plan it for another day" :aria-label="'Snooze: ' + r.title"><x-icon name="alarm-clock" :size="17" /></button>
                                                </x-slot:trigger>
                                                <div role="menu" class="flex flex-col">
                                                    <button type="button" role="menuitem" class="flex h-8 items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); plan(r, '{{ $key }}', data.tomorrow)">Tomorrow</button>
                                                    <button type="button" role="menuitem" class="flex h-8 items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="close(); plan(r, '{{ $key }}', nextWeek)">Next week</button>
                                                    <label class="flex h-8 items-center gap-2 px-2 text-[13px] text-fg-2">Pick a date
                                                        <input type="date" class="input h-7 flex-1 px-1 text-[12px]" :min="data.tomorrow" @change="$event.target.value && (close(), plan(r, '{{ $key }}', $event.target.value))"></label>
                                                </div>
                                            </x-popover>
                                        </template>
                                        <button type="button" x-show="r.plan && '{{ $key }}' !== 'today'" class="{{ $act }}" @click="plan(r, '{{ $key }}', data.today)" title="Schedule today" :aria-label="'Schedule today: ' + r.title"><x-icon name="sun" :size="17" /></button>
                                    @endif
                                </div>
                            </li>
                        </template>
                    </ul>
                    @if ($key === 'soon')
                        <button type="button" x-show="rows('soon').length > 5 && !more" class="btn btn-quiet btn-sm mt-1" @click="more = true" x-text="'Show ' + (rows('soon').length - 5) + ' more'"></button>
                    @endif
                </section>
            @endforeach
            <p x-show="empty" class="py-6 text-center text-[13px] text-fg-3">All sorted for today.</p>
        </div>
        <footer class="flex shrink-0 flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-3">
            <x-btn size="sm" variant="quiet" class="mr-auto" @click="turnOff()">Don't show this again</x-btn>
            <x-btn size="sm" x-show="rows('missed').some((r) => r.plan)" @click="missedToToday()">Move all missed to today</x-btn>
            <x-btn size="sm" variant="primary" @click="close()">Close</x-btn>
        </footer>
    </section>
</div>
