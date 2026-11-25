{{-- 2026-11-26, trang Meetings như Asana AI Meetings: tab Upcoming (sự kiện lịch .ics sắp tới) và Previous meetings (biên bản).
     Dữ liệu dựng sẵn ở MeetingService; tab, lọc dự án chạy ở modules/meetings.js (meetingList). --}}
@php
    $row = 'flex items-center gap-3 border-b border-line px-6 py-3 text-[14px]';
@endphp
<x-app-shell title="Meetings" active="meetings">
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="w-full pb-24" x-data="meetingList(@js($meetings), @js($upcoming))">
        <x-page-head title="Meetings" sub="Minutes and suggested tasks from your Google Meet transcripts and recordings." class="!pb-0">
            <x-slot:actions>
                {{-- Bước 7: tự ghi âm (Chrome, Edge trên máy tính) --}}
                <div x-data="recordButton()" x-show="supported" x-cloak>
                    <x-btn variant="primary" size="sm" icon="mic" @click="start()">Record now</x-btn>
                </div>
                @if ($google)
                    <span class="flex items-center gap-1.5 text-[13px] text-fg-3"><x-icon name="video" :size="15" />Google Meet: {{ $google->email }}</span>
                    <form method="POST" action="{{ route('google.disconnect') }}" onsubmit="return confirm('Disconnect Google Meet? Kairo stops getting new transcripts. Meetings you have keep their minutes.')">
                        @csrf
                        @method('DELETE')
                        <x-btn type="submit" size="sm">Disconnect</x-btn>
                    </form>
                @endif
            </x-slot:actions>
        </x-page-head>
        {{-- Bước 4: chưa kết nối, hoặc Google đã thu hồi quyền --}}
        @if (! $google || $google->needs_reconnect)
            <div class="mx-6 mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" @if ($google) role="alert" @endif>
                <x-icon name="video" :size="17" class="{{ $google ? 'text-warn' : 'text-accent' }}" />
                <span class="min-w-0 flex-1">{{ $google
                    ? 'Google access to '.$google->email.' ended. Connect again so Kairo keeps getting your Meet transcripts.'
                    : 'Connect Google Meet: after a call with Transcript on, Kairo writes the minutes and suggests tasks for you.' }}</span>
                <x-btn variant="primary" size="sm" href="{{ url('/google/connect') }}">{{ $google ? 'Reconnect' : 'Connect Google Meet' }}</x-btn>
            </div>
        @endif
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
                    <span x-data="recordButton()" x-show="supported" x-cloak><button type="button" class="btn btn-sm" @click="start(e.id)" :aria-label="'Record ' + e.title"><x-icon name="mic" :size="14" />Record</button></span>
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
