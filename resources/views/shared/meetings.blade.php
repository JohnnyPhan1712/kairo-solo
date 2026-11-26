{{-- MEETINGS (2026-11-26, như view Meetings của Asana; thay trang Meetings ở thanh bên): biên bản cuộc họp của nơi này.
     My tasks: meeting cá nhân + mọi dự án mình tham gia, thêm tab con Upcoming (sự kiện lịch .ics sắp tới) và lọc dự án; dự án: chỉ
     meeting của dự án. Dữ liệu tải khi mở tab (GET /meetings, modules/meetings.js meetingList). Sits inside taskView. --}}
@php
    $row = 'flex items-center gap-3 border-b border-line px-6 py-2.5 text-[14px]';
@endphp
<template x-if="type === 'meetings'">
    <div class="min-h-0 flex-1 overflow-auto pb-24" x-data="meetingList(mode === 'my' ? null : code)">
        <div class="flex h-12 items-center gap-2 border-b border-line px-6" role="toolbar" aria-label="Meeting tools">
            {{-- Tự ghi âm (Chrome, Edge trên máy tính); trong dự án thì meeting thuộc dự án đó --}}
            <span x-data="recordButton()" x-show="supported && canRecord" x-cloak>
                <x-btn size="sm" icon="mic" @click="start(null, pid)">Record now</x-btn>
            </span>
            <div role="tablist" aria-label="Meetings tabs" x-show="!pid" class="ml-2 flex gap-1">
                @foreach (['upcoming' => 'Upcoming', 'previous' => 'Previous meetings'] as $k => $label)
                    <button type="button" role="tab" :aria-selected="tab === '{{ $k }}'" :tabindex="tab === '{{ $k }}' ? 0 : -1" @click="go('{{ $k }}')"
                            class="h-8 rounded-md px-2.5 text-[13px] font-semibold text-fg-3 hover:bg-hover hover:text-fg-2 aria-selected:bg-raised aria-selected:text-fg">{{ $label }}</button>
                @endforeach
            </div>
            <div class="ml-auto flex items-center gap-2" x-show="tab === 'previous' || pid">
                <label x-show="!pid" class="flex items-center gap-2 text-[13px] text-fg-3">Project
                    <select class="input h-8 w-48" x-model="filter">
                        <option value="">All meetings</option>
                        <option value="private">Private (only me)</option>
                        <template x-for="[id, name] in projects" :key="id"><option :value="id" x-text="name"></option></template>
                    </select>
                </label>
                <label class="flex items-center gap-2 text-[13px] text-fg-3">Sort
                    <select class="input h-8 w-32" x-model="sort"><option value="new">Newest</option><option value="old">Oldest</option></select>
                </label>
            </div>
        </div>

        {{-- Chưa kết nối Google Meet, hoặc Google đã thu hồi quyền (như banner "Set up AI Meetings" của Asana) --}}
        <div x-show="loaded && (!google || google.reconnect)" x-cloak class="mx-6 mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" :role="google ? 'alert' : null">
            <x-icon name="video" :size="17" class="text-accent" />
            <span class="min-w-0 flex-1" x-text="google ? 'Google access to ' + google.email + ' ended. Connect again so Kairo keeps getting your Meet transcripts.'
                : 'Connect Google Meet: after a call with Transcript on, Kairo writes the minutes and suggests tasks for you.'"></span>
            <a href="{{ url('/google/connect') }}" class="btn btn-primary btn-sm" x-text="google ? 'Reconnect' : 'Connect Google Meet'"></a>
        </div>

        <p x-show="!loaded" class="px-6 py-6 text-[13px] text-fg-3" role="status">Loading meetings…</p>

        {{-- Upcoming (chỉ My tasks): sự kiện có độ dài chưa kết thúc từ nguồn lịch của mình --}}
        <section x-show="loaded && !pid && tab === 'upcoming'" x-cloak aria-label="Upcoming">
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

        {{-- Previous meetings: biên bản xem được --}}
        <section x-show="loaded && (pid || tab === 'previous')" x-cloak aria-label="Previous meetings">
            <div x-show="shown.length" class="flex h-9 items-center gap-3 border-b border-line px-6 text-[12px] font-semibold text-fg-3">
                <span class="w-[17px]"></span><span class="flex-1">Meeting</span><span x-show="!pid" class="w-40 text-right">Project</span>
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
                    <span x-show="!pid" class="w-40 truncate text-right text-[12px] text-fg-3" x-text="r.project ? r.project.name : 'Private'"></span>
                </a>
            </template>
            <template x-if="!shown.length">
                <div>
                    <x-empty x-show="pid" icon="video" title="No meetings yet" text="Record a meeting here, or move one into this project from its page." />
                    <x-empty x-show="!pid" icon="video" title="No meetings yet" text="After a Google Meet call with Transcript on, its minutes show here." />
                </div>
            </template>
        </section>
    </div>
</template>
