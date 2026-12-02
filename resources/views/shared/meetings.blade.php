{{-- MEETINGS (2026-11-26, như view Meetings và Home của Asana AI Meetings; thay trang Meetings ở thanh bên): biên bản của nơi này.
     My tasks: khung Upcoming (sự kiện lịch .ics sắp tới) rồi mọi meeting cá nhân + của các dự án mình tham gia, bánh răng mở hộp
     cài đặt. Dự án: meeting của dự án, Add meeting gắn meeting cá nhân vào. Bảng: Date, Time, Participants, Tasks (+ Project ở
     My tasks), menu ⋯ từng dòng. Dữ liệu tải khi mở tab (GET /meetings, modules/meetings.js meetingList). Sits inside taskView. --}}
@php
    $mPop = 'panel-slide absolute z-40 right-0 top-full mt-1.5 rounded-lg border border-line-strong bg-raised shadow-[0_18px_40px_-10px_var(--shade)]';
    $mItem = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $dialog = 'panel-slide mx-auto w-[480px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_var(--shade)]';
    $overlay = 'fixed inset-0 z-50 grid place-items-start bg-black/55 pt-[14vh]';
@endphp
<template x-if="type === 'meetings'">
    <div class="min-h-0 flex-1 overflow-auto pb-24" x-data="meetingList(mode === 'my' ? null : code)">
        <div class="flex h-12 items-center gap-2 border-b border-line px-6" role="toolbar" aria-label="Meeting tools">
            {{-- BR08.11: lên lịch họp cho dự án (Asana không có): sự kiện Google Calendar mời thành viên, hiện ở Upcoming của dự án --}}
            <x-btn x-show="pid && canRecord" x-cloak variant="primary" size="sm" icon="calendar-plus" @click="openSchedule()">Schedule meeting</x-btn>
            {{-- Tự ghi âm (Chrome, Edge trên máy tính); trong dự án thì meeting thuộc dự án đó --}}
            <span x-data="recordButton()" x-show="supported && canRecord" x-cloak>
                <x-btn size="sm" icon="mic" @click="start(null, pid)">Record now</x-btn>
            </span>
            <x-btn x-show="pid && canRecord" x-cloak size="sm" icon="plus" @click="adding = true; pick = []">Add meeting recap</x-btn>

            <div class="ml-auto flex items-center gap-1">
                {{-- Filter: dự án (My tasks), người ghi (như Transcriber của Asana), người dự (Participants contains any, như Asana) --}}
                <div class="relative flex items-center" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                    <button type="button" class="qa-btn" :class="filters && 'rounded-r-none pr-1.5'" :data-set="filters ? '' : null" @click="open = !open" :aria-expanded="open" aria-haspopup="dialog">
                        <x-icon name="filter" :size="15" /><span x-text="filters ? 'Filters: ' + filters : 'Filter'"></span>
                    </button>
                    <button type="button" x-show="filters" x-cloak class="qa-btn rounded-l-none border-l-0 px-1.5" data-set @click="clearFilters(); open = false" aria-label="Clear filters" title="Clear filters"><x-icon name="x" :size="13" /></button>
                    <div x-cloak x-show="open" role="dialog" aria-label="Filters" class="{{ $mPop }} flex w-72 flex-col gap-3 p-4">
                        <h2 class="text-[15px] font-semibold">Filters</h2>
                        <label x-show="!pid" class="flex flex-col gap-1 text-[12px] text-fg-3">Project
                            <select class="input h-8" x-model="byProject">
                                <option value="">All meetings</option>
                                <option value="private">Private (only me)</option>
                                <template x-for="[id, name] in projects" :key="id"><option :value="id" x-text="name"></option></template>
                            </select>
                        </label>
                        <label class="flex flex-col gap-1 text-[12px] text-fg-3">Recorded by
                            <select class="input h-8" x-model="byPerson">
                                <option value="">Anyone</option>
                                <option value="me">Me</option>
                                <template x-for="n in people" :key="n"><option :value="n" x-text="n"></option></template>
                            </select>
                        </label>
                        <div class="flex flex-col gap-1 text-[12px] text-fg-3" x-data="{ list: false }" @click.outside="list = false" @focusout="$el.contains($event.relatedTarget) || (list = false)">
                            <span id="mt-participants">Participants · contains any</span>
                            <div class="input flex h-auto min-h-8 cursor-text flex-wrap items-center gap-1 py-1 focus-within:border-accent focus-within:shadow-[0_0_0_1px_var(--accent)]" @click="list = true; $refs.pq.focus()">
                                <template x-for="n in byPeople" :key="n">
                                    <span class="inline-flex items-center gap-1 rounded-full bg-hover py-0.5 pr-1 pl-0.5 text-[12px] text-fg">
                                        <x-avatar-js expr="n === 'me' ? window.kairoPrefs?.me : n" :size="18" /><span x-text="personLabel(n)"></span>
                                        <button type="button" class="rounded-full p-0.5 hover:bg-line" @click.stop="togglePerson(n)" :aria-label="'Remove ' + personLabel(n)"><x-icon name="x" :size="11" /></button>
                                    </span>
                                </template>
                                <input x-ref="pq" type="text" class="h-6 min-w-16 flex-1 border-0 bg-transparent p-0 text-[13px] text-fg shadow-none outline-none focus:ring-0 focus-visible:outline-none" x-model="peopleQuery"
                                       @focus="list = true" @input="list = true; activePerson = 0"
                                       @keydown.escape="list && ($event.stopPropagation(), list = false)"
                                       @keydown.arrow-down.prevent="list = true; activePerson = Math.min(activePerson + 1, personOptions.length - 1)"
                                       @keydown.arrow-up.prevent="activePerson = Math.max(activePerson - 1, 0)"
                                       @keydown.enter.prevent="personOptions[activePerson] && togglePerson(personOptions[activePerson])"
                                       @keydown.backspace="!peopleQuery && byPeople.length && togglePerson(byPeople[byPeople.length - 1])"
                                       aria-labelledby="mt-participants" :placeholder="byPeople.length ? '' : 'Choose people'" role="combobox" aria-haspopup="listbox" aria-autocomplete="list"
                                       :aria-expanded="list" aria-controls="mt-people" :aria-activedescendant="list && personOptions.length ? 'mt-person-' + activePerson : null">
                            </div>
                            <ul x-show="list" x-cloak id="mt-people" role="listbox" aria-labelledby="mt-participants" aria-multiselectable="true" class="max-h-56 overflow-y-auto rounded-md border border-line py-1">
                                <template x-for="(n, i) in personOptions" :key="n">
                                    <li role="option" :id="'mt-person-' + i" aria-selected="false" class="flex cursor-pointer items-center gap-2 px-2 py-1.5 text-[13px] text-fg hover:bg-hover"
                                        :class="[i === activePerson && 'bg-hover', n === 'me' && 'border-t border-line']" @mouseenter="activePerson = i" @click="togglePerson(n)">
                                        <template x-if="n === 'me'"><span class="flex items-center gap-2"><x-icon name="user" :size="18" class="text-fg-3" /><span>Me</span></span></template>
                                        <template x-if="n !== 'me'"><span class="flex min-w-0 items-center gap-2"><x-avatar-js expr="n" :size="22" /><span class="truncate" x-text="n"></span>
                                            <span class="truncate text-fg-3" x-text="window.kairoPeople?.[n]?.email || ''"></span></span></template>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="list && !personOptions.length" x-cloak class="px-2 py-1.5 text-[13px] text-fg-3">No matches</p>
                        </div>
                    </div>
                </div>
                {{-- "Sorts: 1" kèm ✕ về Newest, như Sort của các view khác --}}
                <div class="relative flex items-center" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                    <button type="button" class="qa-btn" :class="sort !== 'new' && 'rounded-r-none pr-1.5'" :data-set="sort !== 'new' ? '' : null" @click="open = !open" :aria-expanded="open" aria-haspopup="listbox" :title="'Sort: ' + sorts[sort]">
                        <x-icon name="arrow-up-down" :size="15" /><span x-text="sort !== 'new' ? 'Sorts: 1' : 'Sort'"></span>
                    </button>
                    <button type="button" x-show="sort !== 'new'" x-cloak class="qa-btn rounded-l-none border-l-0 px-1.5" data-set @click="sort = 'new'; open = false" aria-label="Clear sort" title="Clear sort"><x-icon name="x" :size="13" /></button>
                    <ul x-cloak x-show="open" role="listbox" aria-label="Sort by" class="{{ $mPop }} min-w-48 p-1">
                        <template x-for="[k, label] in Object.entries(sorts)" :key="k">
                            <li><button type="button" role="option" :aria-selected="sort === k" class="{{ $mItem }}" :class="sort === k && 'font-semibold'" @click="sort = k; open = false"><span x-text="label"></span><span class="ml-auto text-accent" x-show="sort === k"><x-icon name="check" :size="14" /></span></button></li>
                        </template>
                    </ul>
                </div>
                <button type="button" x-show="!pid" class="btn btn-quiet btn-icon btn-sm" @click="settings = true" aria-label="Meeting settings" title="Meeting settings"><x-icon name="settings" :size="16" /></button>
            </div>
        </div>

        {{-- Chưa kết nối Google Meet, hoặc Google đã thu hồi quyền (như banner "Set up AI Meetings" của Asana) --}}
        <div x-show="loaded && (!google || google.reconnect)" x-cloak class="mx-6 mt-3 flex flex-wrap items-center gap-3 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" :role="google ? 'alert' : null">
            <x-icon name="video" :size="17" class="text-accent" />
            <span class="min-w-0 flex-1" x-text="google ? 'Google access to ' + google.email + ' ended. Connect again so Kairo keeps getting your Meet transcripts.'
                : 'Connect Google Meet: after a call with Transcript on, Kairo writes the minutes and suggests tasks for you.'"></span>
            <a href="{{ url('/google/connect') }}" class="btn btn-primary btn-sm" x-text="google ? 'Reconnect' : 'Connect Google Meet'"></a>
        </div>

        {{-- Upcoming của dự án (BR08.11): cuộc họp đã lên lịch hoặc gắn vào dự án, mọi thành viên thấy --}}
        <section x-show="loaded && pid" x-cloak aria-labelledby="mt-p-upcoming" class="mx-6 mt-4 rounded-lg border border-line">
            <h2 id="mt-p-upcoming" class="flex h-11 items-center gap-2 border-b border-line px-4 text-[14px] font-semibold">Upcoming meetings<span class="font-normal text-fg-3" x-show="upcoming.length" x-text="upcoming.length"></span></h2>
            <template x-if="pid">
                <div class="contents">
                    {{-- cột Organizer (người dùng yêu cầu 2026-12-02): biết ai sửa, hủy được cuộc họp --}}
                    <div x-show="upcoming.length" class="flex h-8 items-center gap-3 border-b border-line px-4 text-[12px] font-semibold text-fg-3" aria-hidden="true">
                        <span class="min-w-0 flex-1 pl-[29px]">Meeting</span><span class="hidden w-40 shrink-0 md:block">Organizer</span><span class="hidden w-24 shrink-0 lg:block">Guests</span><span class="w-[178px] shrink-0"></span>
                    </div>
                    <template x-for="e in upcomingShown" :key="e.id">
                        <div class="flex items-center gap-3 border-b border-line px-4 py-2.5 text-[14px] last:border-b-0">
                            <x-icon name="calendar-days" :size="17" class="text-fg-3" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium" x-text="e.title"></p>
                                <p class="text-[12px] text-fg-3" x-text="e.when"></p>
                            </div>
                            <span class="hidden w-40 shrink-0 items-center gap-2 text-[13px] text-fg-2 md:flex" :title="e.scheduled ? 'Scheduled in Kairo by ' + e.by : 'Added from ' + e.by + '\'s calendar'">
                                <template x-if="e.by"><x-avatar-js expr="e.by" :size="20" /></template><span class="truncate" x-text="(e.by || '—') + (e.canEdit ? ' (you)' : '')"></span></span>
                            <span class="hidden w-24 shrink-0 items-center lg:flex" :aria-label="'Guests: ' + e.people.join(', ')">
                                <template x-for="n in e.people.slice(0, 3)" :key="n"><x-avatar-js expr="n" :size="22" class="-mr-1 ring-2 ring-bg" /></template>
                                <span x-show="e.people.length > 3" class="ml-2 text-[12px] text-fg-3" x-text="'+' + (e.people.length - 3)"></span>
                            </span>
                            <span class="flex w-[178px] shrink-0 items-center justify-end gap-1">
                            <a x-show="e.link" :href="e.link" target="_blank" rel="noopener noreferrer" class="btn btn-quiet btn-sm" :aria-label="'Join ' + e.title"><x-icon name="external-link" :size="14" />Join</a>
                            {{-- Record từ 5 phút trước giờ họp tới hết giờ; meeting ghi được vào thẳng dự án --}}
                            <span x-data="recordButton()" x-show="supported && canRecord && canStart(e)" x-cloak><button type="button" class="btn btn-primary btn-sm" @click="start(e.event, pid, e.id)" :aria-label="'Record ' + e.title"><x-icon name="mic" :size="14" />Record</button></span>
                            {{-- cách A: Edit, Cancel meeting chỉ người lên lịch; Remove from project: cuộc họp gắn vào, hoặc Chủ dự án --}}
                            <div class="relative" x-show="e.canEdit || e.canRemove" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Actions for ' + e.title"><x-icon name="ellipsis" :size="16" /></button>
                                <ul x-cloak x-show="open" role="menu" :aria-label="e.title" class="{{ $mPop }} min-w-48 p-1">
                                    <li x-show="e.canEdit"><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; openSchedule(e)"><x-icon name="pencil" :size="15" class="text-fg-3" />Edit meeting…</button></li>
                                    <li x-show="e.canEdit"><button type="button" role="menuitem" class="{{ $mItem }} text-danger" @click="open = false; cancelPlanned(e)"><x-icon name="x" :size="15" />Cancel meeting</button></li>
                                    <li x-show="e.canRemove"><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; unplan(e)"><x-icon name="x" :size="15" class="text-fg-3" />Remove from project</button></li>
                                </ul>
                            </div>
                            </span>
                        </div>
                    </template>
                </div>
            </template>
            <button type="button" x-show="upcoming.length > upcomingShown.length || allUpcoming && upcoming.length > 5" class="h-9 w-full px-4 text-left text-[13px] text-fg-3 hover:bg-hover hover:text-fg-2"
                    @click="allUpcoming = !allUpcoming" x-text="allUpcoming ? 'Show less' : 'Show all (' + upcoming.length + ')'"></button>
            <p x-show="!upcoming.length" class="px-4 py-6 text-center text-[13px] text-fg-3" x-text="canRecord ? 'No upcoming meetings. Schedule one, or add one from Upcoming meetings in My tasks.' : 'No upcoming meetings.'"></p>
        </section>

        {{-- Upcoming (My tasks, như Home của Asana): sự kiện có độ dài chưa kết thúc từ nguồn lịch của mình --}}
        <section x-show="loaded && !pid" x-cloak aria-labelledby="mt-upcoming" class="mx-6 mt-4 rounded-lg border border-line">
            <h2 id="mt-upcoming" class="flex h-11 items-center gap-2 border-b border-line px-4 text-[14px] font-semibold">Upcoming meetings<span class="font-normal text-fg-3" x-show="upcoming.length" x-text="upcoming.length"></span></h2>
            <template x-for="e in upcomingShown" :key="e.id">
                <div class="flex items-center gap-3 border-b border-line px-4 py-2.5 text-[14px] last:border-b-0">
                    <x-icon name="calendar-days" :size="17" class="text-fg-3" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-medium" x-text="e.title"></p>
                        <p class="text-[12px] text-fg-3" x-text="e.when"></p>
                    </div>
                    {{-- BR08.11: cuộc họp thuộc dự án nào (Add to project ở menu ⋯) --}}
                    <a x-show="e.project" :href="e.project && '/projects/' + e.project.id + '?view=meetings'" class="hidden max-w-48 shrink-0 items-center gap-1.5 rounded-md border border-line px-2 py-0.5 text-[12px] text-fg-2 hover:bg-hover md:inline-flex"><x-icon name="folder-kanban" :size="13" class="shrink-0 text-fg-3" /><span class="truncate" x-text="e.project?.name"></span></a>
                    <a x-show="e.link" :href="e.link" target="_blank" rel="noopener noreferrer" class="btn btn-quiet btn-sm" :aria-label="(e.call ? 'Join ' : 'Open ') + e.title"><x-icon name="external-link" :size="14" /><span x-text="e.call ? 'Join' : 'Open'"></span></a>
                    {{-- như Start của Asana: chỉ từ 5 phút trước giờ họp tới hết giờ --}}
                    <span x-data="recordButton()" x-show="supported && canStart(e)" x-cloak><button type="button" class="btn btn-primary btn-sm" @click="start(e.id)" :aria-label="'Record ' + e.title"><x-icon name="mic" :size="14" />Record</button></span>
                    {{-- Menu ⋯: Add to project (BR08.11); Hide (bước 16: chức năng ẩn của ngăn Lịch, thôi tính bận ở Planner, có Undo) --}}
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Actions for ' + e.title"><x-icon name="ellipsis" :size="16" /></button>
                        <ul x-cloak x-show="open" role="menu" :aria-label="e.title" class="{{ $mPop }} min-w-48 p-1">
                            <li x-show="!e.project && choices.length"><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; attaching = e; attachTo = ''"><x-icon name="folder-kanban" :size="15" class="text-fg-3" />Add to project…</button></li>
                            <li><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; hide(e)"><x-icon name="eye-off" :size="15" class="text-fg-3" />Hide</button></li>
                        </ul>
                    </div>
                </div>
            </template>
            <button type="button" x-show="upcoming.length > upcomingShown.length || allUpcoming && upcoming.length > 5" class="h-9 w-full px-4 text-left text-[13px] text-fg-3 hover:bg-hover hover:text-fg-2"
                    @click="allUpcoming = !allUpcoming" x-text="allUpcoming ? 'Show less' : 'Show all (' + upcoming.length + ')'"></button>
            <div x-show="!upcoming.length" class="flex flex-col items-center gap-2 px-4 py-6 text-center text-[13px] text-fg-3">
                <x-icon name="calendar-days" :size="20" />
                {{-- Add mở hộp Settings › Integrations tại chỗ với form thêm (như nút + ở ngăn Lịch), không rời view --}}
                <template x-if="!sources.length">
                    <div class="contents">
                        <p>Add a calendar to see your upcoming meetings here, with Record 5 minutes before they start.</p>
                        <button type="button" class="btn btn-sm" @click="$dispatch('open-settings', 'integrations?add=1')"><x-icon name="plus" :size="14" />Add a calendar</button>
                    </div>
                </template>
                <template x-if="sources.length">
                    <div class="contents">
                        <p x-text="'No upcoming meetings in ' + sources.join(', ') + '. Events with a Meet, Zoom or Teams link, or with guests, show here.'"></p>
                        <button type="button" class="btn btn-sm" @click="$dispatch('open-settings', 'integrations')">Manage calendars</button>
                    </div>
                </template>
            </div>
        </section>
        <h2 x-show="loaded" class="px-6 pb-1 pt-6 text-[15px] font-semibold">Meetings</h2>

        {{-- Bảng (như Asana): Meeting, Date, Time, Participants, Tasks, Project (My tasks), ⋯ --}}
        <div role="table" aria-label="Meetings" class="mt-1 lg:min-w-[50rem]">
            <div role="row" class="flex h-9 items-center gap-3 border-b border-line px-6 text-[12px] font-semibold text-fg-3">
                <span role="columnheader" class="min-w-32 flex-[2] lg:min-w-48 pl-7">Meeting</span>
                <span role="columnheader" class="min-w-28 flex-1">Date</span>
                <span role="columnheader" class="hidden min-w-24 flex-1 lg:block">Time</span>
                <span role="columnheader" class="hidden min-w-28 flex-1 lg:block">Participants</span>
                <span role="columnheader" class="min-w-36 flex-1">Tasks</span>
                <span role="columnheader" x-show="!pid" class="hidden min-w-48 flex-1 md:block">Project</span>
                <span class="ml-auto w-8 shrink-0"><span class="sr-only">Actions</span></span>
            </div>
            {{-- Hàng xương lúc tải (như Asana) --}}
            <template x-if="!loaded">
                <div role="status" aria-label="Loading meetings">
                    <template x-for="i in 3" :key="i"><div class="flex h-12 items-center border-b border-line px-6"><span class="h-3 animate-pulse rounded bg-hover" :style="'width:' + (16 + i * 6) + '%'"></span></div></template>
                </div>
            </template>
            <template x-for="r in shown" :key="r.id">
                <div role="row" class="flex min-h-12 items-center gap-3 border-b border-line px-6 py-1.5 text-[14px] hover:bg-hover">
                    <span role="cell" class="flex min-w-32 flex-[2] lg:min-w-48"><a :href="'/meetings/' + r.id" class="flex min-w-0 flex-1 items-center gap-2.5">
                        <span x-show="r.source === 'meet'" class="shrink-0" title="Google Meet transcript"><x-icon name="video" :size="17" class="text-fg-3" /></span>
                        <span x-show="r.source === 'recording'" class="shrink-0" title="Recorded in Kairo"><x-icon name="mic" :size="17" class="text-fg-3" /></span>
                        <span class="truncate font-medium" x-text="r.title"></span>
                        <span x-show="r.status === 'recording'" class="badge badge-danger shrink-0">Recording</span>
                        <span x-show="r.status === 'processing'" class="badge badge-accent shrink-0">Writing minutes…</span>
                        <span x-show="r.status === 'failed'" class="badge badge-warn shrink-0">Failed</span>
                    </a></span>
                    <span role="cell" class="min-w-28 flex-1 text-[13px] text-fg-2" x-text="r.date"></span>
                    <span role="cell" class="hidden min-w-24 flex-1 text-[13px] text-fg-2 lg:block" x-text="r.time"></span>
                    <span role="cell" class="hidden min-w-28 flex-1 items-center lg:flex" :aria-label="r.participants.join(', ') || 'No participants'">
                        <template x-for="n in r.participants.slice(0, 3)" :key="n"><x-avatar-js expr="n" :size="22" class="-mr-1 ring-2 ring-bg" /></template>
                        <span x-show="r.participants.length > 3" class="ml-2 text-[12px] text-fg-3" x-text="'+' + (r.participants.length - 3)"></span>
                    </span>
                    <span role="cell" class="min-w-36 flex-1 text-[13px] text-fg-2">
                        <span x-text="r.made ? r.made + (r.made === 1 ? ' task' : ' tasks') : (r.pending ? '' : '—')"></span><span x-show="r.made && r.pending" class="text-fg-3"> · </span><span x-show="r.pending" class="text-accent-text" x-text="r.pending + ' to review'"></span>
                    </span>
                    <span role="cell" x-show="!pid" class="hidden min-w-48 flex-1 truncate text-[13px] text-fg-3 md:block" x-text="r.project ? r.project.name : 'Private'"></span>
                    {{-- Menu ⋯ (như cột Actions của Asana) --}}
                    <div role="cell" class="relative ml-auto w-8 shrink-0" x-data="{ open: false }" @click.outside="open = false" @keydown.escape.stop="open = false">
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="open = !open" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Actions for ' + r.title"><x-icon name="ellipsis" :size="16" /></button>
                        <ul x-cloak x-show="open" role="menu" :aria-label="r.title" class="{{ $mPop }} min-w-48 p-1">
                            <li><a role="menuitem" :href="'/meetings/' + r.id" class="{{ $mItem }}"><x-icon name="external-link" :size="15" class="text-fg-3" />Open</a></li>
                            <li x-show="r.canEdit && choices.some((c) => c.id !== r.project?.id)"><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; moving = r; moveTo = ''"><x-icon name="folder-kanban" :size="15" class="text-fg-3" />Move to project…</button></li>
                            <li x-show="r.canMakePrivate"><button type="button" role="menuitem" class="{{ $mItem }}" @click="open = false; move(r, null)"><x-icon name="lock" :size="15" class="text-fg-3" />Make private</button></li>
                            <li x-show="r.canDelete" class="mt-1 border-t border-line pt-1"><button type="button" role="menuitem" class="{{ $mItem }} text-danger" @click="open = false; remove(r)"><x-icon name="trash-2" :size="15" />Delete</button></li>
                        </ul>
                    </div>
                </div>
            </template>
            <template x-if="loaded && !shown.length">
                <div>
                    <x-empty x-show="filters" icon="filter" title="No meetings match these filters" text="Clear the filters to see every meeting." />
                    <x-empty x-show="!filters && pid" icon="video" title="No meetings yet" text="Record a meeting here, or add one of your meetings to this project." />
                    <x-empty x-show="!filters && !pid" icon="video" title="No meetings yet" text="Record a meeting, or connect Google Meet to get the minutes of your calls." />
                </div>
            </template>
        </div>

        {{-- Add meeting (dự án): chọn meeting cá nhân của mình để gắn vào dự án (như "Add meeting recap" của Asana) --}}
        <template x-if="adding">
            <div class="{{ $overlay }}" @click.self="adding = false" @keydown.escape.window="adding = false">
                <section role="dialog" aria-modal="true" aria-labelledby="mt-add-title" class="{{ $dialog }}">
                    <h2 id="mt-add-title" class="text-[15px] font-semibold">Add meeting recap</h2>
                    <p class="mt-1 text-[13px] text-fg-3">Pick your private meetings to share with this project. Their minutes come along and every member can see them.</p>
                    <ul class="mt-3 max-h-72 overflow-y-auto rounded-md border border-line" x-show="mine.length">
                        <template x-for="r in mine" :key="r.id">
                            <li><label class="flex cursor-pointer items-center gap-3 border-b border-line px-3 py-2 text-[13px] last:border-b-0 hover:bg-hover">
                                <input type="checkbox" :value="r.id" x-model.number="pick">
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium" x-text="r.title"></span><span class="text-[12px] text-fg-3" x-text="r.when"></span></span>
                            </label></li>
                        </template>
                    </ul>
                    <p x-show="!mine.length" class="mt-3 rounded-md border border-line px-3 py-4 text-center text-[13px] text-fg-3">You have no private meetings to add.</p>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-btn size="sm" @click="adding = false">Cancel</x-btn>
                        <x-btn variant="primary" size="sm" x-bind:disabled="!pick.length" @click="addPicked()"><span x-text="pick.length > 1 ? 'Add ' + pick.length + ' meetings' : 'Add meeting'"></span></x-btn>
                    </div>
                </section>
            </div>
        </template>

        {{-- Schedule meeting (BR08.11): sự kiện trên Google Calendar của mình, mời thành viên dự án đã chọn --}}
        <template x-if="form">
            <div class="{{ $overlay }} !pt-[8vh]" @click.self="form = null" @keydown.escape.window="form = null">
                <section role="dialog" aria-modal="true" aria-labelledby="mt-sch-h" class="{{ $dialog }} !w-[520px]">
                    <div class="flex items-center"><h2 id="mt-sch-h" class="text-[17px] font-semibold" x-text="form.id ? 'Edit meeting' : 'Schedule meeting'"></h2>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="form = null" aria-label="Close"><x-icon name="x" :size="16" /></button></div>
                    <template x-if="!canSchedule">
                        <div class="mt-3 text-[13px]">
                            <p class="text-fg-3" x-text="google?.reconnect ? 'Google access to ' + google.email + ' ended. Connect again so Kairo can put meetings on your Google Calendar.'
                                : 'Connect Google so Kairo can put the meeting on your Google Calendar and send the invites.'"></p>
                            <div class="mt-4 flex justify-end gap-2"><x-btn size="sm" @click="form = null">Cancel</x-btn><a href="{{ url('/google/connect') }}" class="btn btn-primary btn-sm" x-text="google ? 'Reconnect Google' : 'Connect Google'"></a></div>
                        </div>
                    </template>
                    <template x-if="canSchedule">
                        <form @submit.prevent="schedule()" class="text-[13px]">
                            <p class="mt-1 text-fg-3" x-text="form.id ? 'Changes go to your Google Calendar and Google tells the guests.' : 'It goes on your Google Calendar and shows in this project\'s Upcoming meetings.'"></p>
                            <label class="mt-4 flex flex-col gap-1 text-[12px] text-fg-3">Title<input id="mt-sch-title" class="input h-9 text-[14px] text-fg" x-model="form.title" maxlength="255" required></label>
                            <div class="mt-3 flex items-end gap-2">
                                <div class="flex min-w-0 flex-1 flex-col gap-1 text-[12px] text-fg-3"><span aria-hidden="true">Date</span><x-date-field x-model="form.date" min="form.today" label="'Date'" class="w-full" /></div>
                                <label class="flex flex-col gap-1 text-[12px] text-fg-3">Start
                                    <select class="input h-9 w-24 num text-fg" @change="setStart($event.target.value)"><template x-for="t in times" :key="t"><option :value="t" x-text="t" :selected="t === form.start"></option></template></select></label>
                                <span class="pb-2 text-fg-3" aria-hidden="true">–</span>
                                <label class="flex flex-col gap-1 text-[12px] text-fg-3">End
                                    <select class="input h-9 w-24 num text-fg" @change="form.end = $event.target.value"><template x-for="t in times" :key="t"><option :value="t" x-text="t" :selected="t === form.end"></option></template></select></label>
                            </div>
                            <div class="mt-3 flex items-center justify-between text-[12px] text-fg-3"><span id="mt-sch-guests">Guests · project members</span>
                                <button type="button" x-show="members.length" class="text-accent-text hover:underline" @click="form.guests = form.guests.length === members.length ? [] : members.map((m) => m.id)" x-text="form.guests.length === members.length ? 'Clear all' : 'Select all'"></button></div>
                            <ul class="mt-1 max-h-48 overflow-y-auto rounded-md border border-line" aria-labelledby="mt-sch-guests" x-show="members.length">
                                <template x-for="m in members" :key="m.id">
                                    <li><label class="flex cursor-pointer items-center gap-3 border-b border-line px-3 py-2 last:border-b-0 hover:bg-hover">
                                        <input type="checkbox" :value="m.id" x-model.number="form.guests"><x-avatar-js expr="m.name" :size="22" />
                                        <span class="min-w-0 flex-1 truncate" x-text="m.name"></span><span class="text-[12px] text-fg-3" x-text="m.role"></span>
                                    </label></li>
                                </template>
                            </ul>
                            <p x-show="!members.length" class="mt-1 rounded-md border border-line px-3 py-3 text-center text-fg-3">This project has no other members to invite.</p>
                            <label class="mt-3 flex items-center gap-2" :class="form.hadMeet && 'text-fg-3'"><input type="checkbox" x-model="form.meet" :disabled="form.hadMeet"><span x-text="form.hadMeet ? 'Has a Google Meet link' : 'Add a Google Meet link'"></span></label>
                            <label class="mt-3 flex flex-col gap-1 text-[12px] text-fg-3">Agenda (optional)<textarea class="input min-h-16 py-2 text-[13px] text-fg" x-model="form.agenda" maxlength="5000" placeholder="What to cover"></textarea></label>
                            <div class="mt-4 flex items-center gap-2">
                                <span class="min-w-0 flex-1 truncate text-[12px] text-fg-3" role="status" x-text="formError || 'Invites are sent from ' + google.email"></span>
                                <x-btn size="sm" @click="form = null">Cancel</x-btn>
                                <x-btn type="submit" variant="primary" size="sm" x-bind:disabled="!!formError || saving"><span x-text="saving ? 'Saving…' : form.id ? 'Save' : 'Schedule'"></span></x-btn>
                            </div>
                        </form>
                    </template>
                </section>
            </div>
        </template>

        {{-- Upcoming (My tasks) › ⋯ › Add to project: cuộc họp hiện ở Upcoming của dự án, Record và bản chép lời Meet vào dự án --}}
        <template x-if="attaching">
            <div class="{{ $overlay }}" @click.self="attaching = null" @keydown.escape.window="attaching = null">
                <section role="dialog" aria-modal="true" aria-labelledby="mt-att-title" class="{{ $dialog }}">
                    <h2 id="mt-att-title" class="text-[15px] font-semibold">Add to project</h2>
                    <p class="mt-1 truncate text-[13px] text-fg-3" x-text="attaching.title + ' · ' + attaching.when"></p>
                    <p class="mt-2 text-[13px] text-fg-3">Every member sees it in the project's Upcoming meetings, and its recording or Meet transcript goes to the project.</p>
                    <select class="input mt-3 h-9 w-full" x-model="attachTo" aria-label="Project">
                        <option value="">Pick a project</option>
                        <template x-for="c in choices" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                    </select>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-btn size="sm" @click="attaching = null">Cancel</x-btn>
                        <x-btn variant="primary" size="sm" x-bind:disabled="!attachTo" @click="attach()">Add</x-btn>
                    </div>
                </section>
            </div>
        </template>

        {{-- Menu ⋯ › Move to project --}}
        <template x-if="moving">
            <div class="{{ $overlay }}" @click.self="moving = null" @keydown.escape.window="moving = null">
                <section role="dialog" aria-modal="true" aria-labelledby="mt-move-title" class="{{ $dialog }}">
                    <h2 id="mt-move-title" class="text-[15px] font-semibold">Move to project</h2>
                    <p class="mt-1 truncate text-[13px] text-fg-3" x-text="moving.title"></p>
                    <select class="input mt-3 h-9 w-full" x-model="moveTo" aria-label="Project">
                        <option value="">Pick a project</option>
                        <template x-for="c in choices.filter((c) => c.id !== moving.project?.id)" :key="c.id"><option :value="c.id" x-text="c.name"></option></template>
                    </select>
                    <div class="mt-4 flex justify-end gap-2">
                        <x-btn size="sm" @click="moving = null">Cancel</x-btn>
                        <x-btn variant="primary" size="sm" x-bind:disabled="!moveTo" @click="move(moving, moveTo)">Move</x-btn>
                    </div>
                </section>
            </div>
        </template>

        {{-- Bánh răng (My tasks, như cài đặt AI Meetings của Asana): cách chép lời và nguồn lịch --}}
        <template x-if="settings">
            <div class="{{ $overlay }}" @click.self="settings = false" @keydown.escape.window="settings = false">
                <section role="dialog" aria-modal="true" aria-labelledby="mt-set-title" class="{{ $dialog }} !w-[560px]">
                    <div class="flex items-center"><h2 id="mt-set-title" class="text-[17px] font-semibold">Meeting settings</h2>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="settings = false" aria-label="Close"><x-icon name="x" :size="16" /></button></div>

                    <h3 class="mt-4 text-[14px] font-semibold">Transcription</h3>
                    <div class="mt-2 rounded-lg border border-line p-4 text-[13px]">
                        <p class="flex items-center gap-2 font-semibold"><x-icon name="video" :size="16" />Google Meet transcripts</p>
                        <p class="mt-1 text-fg-3">After a call with Transcript on, Kairo gets the transcript and writes the minutes. Meet transcribes English, French, German, Italian, Japanese, Korean, Portuguese (Brazil) and Spanish, not Vietnamese: for a meeting in Vietnamese, use Record now.</p>
                        <div class="mt-3 flex flex-wrap items-center gap-2">
                            <template x-if="google">
                                <span class="flex items-center gap-2"><span :class="google.reconnect ? 'text-warn' : 'text-fg-2'" x-text="(google.reconnect ? 'Access ended: ' : 'Connected: ') + google.email"></span></span>
                            </template>
                            <a href="{{ url('/google/connect') }}" class="btn btn-sm" x-show="!google || google.reconnect" x-text="google ? 'Reconnect' : 'Connect Google Meet'"></a>
                            <form x-show="google" method="POST" action="{{ route('google.disconnect') }}" onsubmit="return confirm('Disconnect Google Meet? Kairo stops getting new transcripts. Meetings you have keep their minutes.')">
                                @csrf
                                @method('DELETE')
                                <x-btn type="submit" size="sm">Disconnect</x-btn>
                            </form>
                        </div>
                    </div>
                    <div class="mt-2 rounded-lg border border-line p-4 text-[13px]" x-data="{ ok: window.MediaRecorder && !!navigator.mediaDevices?.getDisplayMedia }">
                        <p class="flex items-center gap-2 font-semibold"><x-icon name="mic" :size="16" />Record in this browser</p>
                        <p class="mt-1 text-fg-3">Record now captures the audio of your meeting tab and your microphone, in any language. Gemini transcribes it, then the audio is deleted. Works in Chrome and Edge on a computer.</p>
                        <p class="mt-2" :class="ok ? 'text-fg-2' : 'text-warn'" x-text="ok ? 'This browser can record.' : 'This browser cannot record a meeting tab.'"></p>
                    </div>

                    <h3 class="mt-4 text-[14px] font-semibold">Calendar</h3>
                    <div class="mt-2 flex items-center gap-3 rounded-lg border border-line p-4 text-[13px]">
                        <x-icon name="calendar-days" :size="16" />
                        <span class="min-w-0 flex-1 text-fg-3" x-text="sources.length ? 'Upcoming meetings come from ' + sources.join(', ') + ': events with a Meet, Zoom or Teams link, or with guests.' : 'No calendar added yet. Add an Event calendar to see upcoming meetings.'"></span>
                        <button type="button" class="btn btn-sm" @click="settings = false; $dispatch('open-settings', sources.length ? 'integrations' : 'integrations?add=1')" x-text="sources.length ? 'Manage calendars' : 'Add a calendar'"></button>
                    </div>
                </section>
            </div>
        </template>
    </div>
</template>
