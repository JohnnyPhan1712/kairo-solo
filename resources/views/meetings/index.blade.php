{{-- 2026-11-26, trang Meetings như Asana AI Meetings: tab Upcoming (sự kiện lịch .ics sắp tới) và Previous meetings (biên bản).
     Dữ liệu dựng sẵn ở MeetingService; tab, lọc dự án chạy ở modules/meetings.js (meetingList). --}}
@php
    $row = 'flex items-center gap-3 border-b border-line px-6 py-3 text-[14px]';
@endphp
<x-app-shell title="Meetings" active="meetings">
    <div class="w-full pb-24" x-data="meetingList(@js($meetings), @js($upcoming))">
        <x-page-head title="Meetings" sub="Minutes and suggested tasks from your Google Meet transcripts and recordings." class="!pb-0" />
        <div role="tablist" aria-label="Meetings tabs" class="flex gap-1 border-b border-line px-6 pt-2">
            @foreach (['upcoming' => 'Upcoming', 'previous' => 'Previous meetings'] as $k => $label)
                <button type="button" role="tab" :aria-selected="tab === '{{ $k }}'" :tabindex="tab === '{{ $k }}' ? 0 : -1" @click="go('{{ $k }}')"
                        class="-mb-px flex h-10 items-center border-b-2 border-transparent px-2.5 text-[14px] font-semibold text-fg-3 transition-colors duration-150 hover:text-fg-2 aria-selected:border-accent aria-selected:text-fg">{{ $label }}</button>
            @endforeach
        </div>

        {{-- Upcoming: sự kiện có độ dài chưa kết thúc từ nguồn lịch của mình --}}
        <section x-show="tab === 'upcoming'" role="tabpanel" aria-label="Upcoming">
            <template x-for="e in upcoming" :key="e.id">
                <div class="{{ $row }}">
                    <x-icon name="calendar-days" :size="17" class="text-fg-3" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium" x-text="e.title"></p>
                        <p class="text-[12px] text-fg-3"><span x-text="e.when"></span><span x-show="e.meet"> · Kairo gets the minutes when Transcript is on in Meet</span></p>
                    </div>
                    <a x-show="e.link" :href="e.link" target="_blank" rel="noopener noreferrer" class="btn btn-quiet btn-sm"><x-icon name="external-link" :size="14" />Open</a>
                </div>
            </template>
            <template x-if="!upcoming.length">
                <x-empty icon="calendar-days" title="No upcoming meetings" text="Meetings from your calendar sources show here. Add a calendar in Settings › Integrations." />
            </template>
        </section>

        {{-- Previous meetings: biên bản xem được, lọc theo dự án --}}
        <section x-show="tab === 'previous'" x-cloak role="tabpanel" aria-label="Previous meetings">
            <div class="flex items-center gap-2 border-b border-line px-6 py-2">
                <label class="flex items-center gap-2 text-[13px] text-fg-3">Project
                    <select class="input h-8 w-56" x-model="project">
                        <option value="">All meetings</option>
                        <option value="private">Private (only me)</option>
                        <template x-for="[id, name] in projects" :key="id"><option :value="id" x-text="name"></option></template>
                    </select>
                </label>
            </div>
            <template x-for="r in shown" :key="r.id">
                <a :href="'/meetings/' + r.id" class="{{ $row }} hover:bg-hover">
                    <span x-show="r.source === 'meet'"><x-icon name="video" :size="17" class="text-fg-3" /></span>
                    <span x-show="r.source === 'recording'"><x-icon name="mic" :size="17" class="text-fg-3" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium" x-text="r.title"></p>
                        <p class="text-[12px] text-fg-3" x-text="r.when"></p>
                    </div>
                    <span x-show="r.status === 'recording'" class="badge badge-danger">Recording</span>
                    <span x-show="r.status === 'processing'" class="badge badge-accent">Writing minutes…</span>
                    <span x-show="r.status === 'failed'" class="badge badge-warn">Failed</span>
                    <span class="w-40 truncate text-right text-[12px] text-fg-3" x-text="r.project ? r.project.name : 'Private'"></span>
                </a>
            </template>
            <template x-if="!shown.length">
                <x-empty icon="video" title="No meetings yet" text="After a Google Meet call with Transcript on, its minutes show here." />
            </template>
        </section>
    </div>
</x-app-shell>
