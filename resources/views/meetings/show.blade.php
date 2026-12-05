{{-- 2026-11-26, một meeting như Asana: tên, giờ, dự án; biên bản AI (Page, sửa được, có Version history); bản chép lời
     chỉ đọc. Bước 14: bố cục như Inbox (thanh đầu, thanh thông tin có đường kẻ, các khối có tiêu đề nhóm, cột giữa 900px).
     Logic ở modules/meetings.js (meetingPage). --}}
@php($group = 'flex items-center gap-2 border-b border-line pt-6 pb-2 text-[14px] font-medium text-fg-2')
<x-app-shell :title="$meeting['title']" :active="$meeting['project'] ? 'project:'.$meeting['project']['id'] : 'my-tasks'">
    <div class="w-full pb-24" x-data="meetingPage(@js($meeting), @js($projects))">
        <div class="flex flex-wrap items-end justify-between gap-4 border-b border-line px-6 pt-3 pb-3">
            <div class="min-w-0">
                <a :href="back" class="inline-flex items-center gap-1 text-[13px] text-fg-3 hover:text-fg-2"><x-icon name="arrow-left" :size="14" /><span x-text="m.project ? m.project.name : 'My tasks'"></span></a>
                <h1 class="mt-1 text-xl font-semibold leading-tight tracking-tight text-fg" x-text="m.title"></h1>
            </div>
            <div class="flex shrink-0 items-center gap-2">
                <span class="text-[12px] text-fg-3" x-show="saving" role="status">Saving…</span>
                <button type="button" x-show="m.page" x-cloak class="btn btn-quiet btn-icon btn-sm" @click="openHistory()" :aria-expanded="$store.pageHistory.open && $store.pageHistory.page?.id === m.page?.id" aria-controls="page-history-modal" aria-label="Version history" title="Version history"><x-icon name="history" :size="16" /></button>
                <button type="button" x-show="m.canEdit && m.status === 'ready' && m.transcript.length" class="btn btn-sm" @click="regenerate()"><x-icon name="refresh-cw" :size="14" />Regenerate</button>
                <template x-if="m.canDelete">
                    <button type="button" class="btn btn-quiet btn-sm" @click="remove()"><x-icon name="trash-2" :size="15" />Delete</button>
                </template>
            </div>
        </div>

        {{-- Thanh thông tin như thanh công cụ của Inbox: giờ, dự án, người dự (tên Kairo khi khớp email), người ghi, link họp --}}
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-b border-line px-6 py-2 text-[13px] text-fg-3">
            <span class="flex items-center gap-1.5"><x-icon name="calendar-days" :size="15" /><span x-text="m.when"></span></span>
            <label class="flex items-center gap-1.5"><x-icon name="folder-kanban" :size="15" /><span class="sr-only">Project</span>
                <select class="input h-8 w-56 max-w-full" :disabled="!m.canEdit" @change="setProject($event.target.value)">
                    <option value="" :selected="!m.project" :disabled="!m.canPrivate">Private (only me)</option>
                    <template x-if="m.project && !projects.some((p) => p.id === m.project.id)"><option :value="m.project.id" selected x-text="m.project.name"></option></template>
                    <template x-for="p in projects" :key="p.id"><option :value="p.id" :selected="m.project?.id === p.id" x-text="p.name"></option></template>
                </select>
            </label>
            <span x-show="m.participants.length" class="flex items-center gap-2" :title="m.participants.join(', ')">
                <span class="flex" role="img" :aria-label="'Participants: ' + m.participants.join(', ')">
                    <template x-for="n in m.participants.slice(0, 5)" :key="n"><x-avatar-js expr="n" :size="22" class="-mr-1 ring-2 ring-bg" /></template>
                </span>
                <span class="ml-1" x-text="m.participants.length === 1 ? m.participants[0] : m.participants.length + ' people'"></span>
            </span>
            <span x-show="m.by" x-text="'Recorded by ' + m.by"></span>
            <span x-show="m.organizer" x-text="'Organizer: ' + m.organizer"></span>
            <a x-show="m.link" :href="m.link" target="_blank" rel="noopener noreferrer" class="flex items-center gap-1 text-accent-text hover:underline"><x-icon name="external-link" :size="14" />Meeting link</a>
        </div>

        <div class="px-6"><div class="mx-auto max-w-[900px]">

        <div x-show="m.status === 'processing'" class="mt-6 flex items-center gap-2 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" role="status">
            <x-icon name="sparkles" :size="16" class="text-accent" />Kairo is writing the minutes. This page updates when they are ready.
        </div>
        {{-- Bước 7: thanh ghi âm (người đang ghi) hoặc thông báo đang ghi (người khác); logic ở modules/recorder.js --}}
        <template x-if="m.status === 'recording' && !m.canRecord">
            <div class="mt-6 flex items-center gap-2 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" role="status">
                <x-icon name="mic" :size="16" class="text-danger" />This meeting is still being recorded.
            </div>
        </template>
        <template x-if="m.canRecord">
            <div x-data="recorder(m)" class="mt-6">
                <div class="flex flex-wrap items-center gap-3 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" role="status">
                    <span class="size-2.5 rounded-full" :class="state === 'recording' ? 'animate-pulse bg-danger' : 'bg-fg-3'" aria-hidden="true"></span>
                    <span class="font-semibold" x-text="state === 'recording' ? 'Recording' : state === 'finishing' ? 'Finishing…' : 'Not recording'"></span>
                    <span class="num text-fg-3" x-text="clock + ' / 2:00:00'"></span>
                    <span x-show="offline" class="text-warn" x-text="'No connection: ' + pendingMinutes + ' min not uploaded yet. Keep this tab open.'"></span>
                    <span x-show="authLost" class="text-warn">You were signed out. Sign in again in another tab; Kairo keeps the recording here.</span>
                    <span class="ml-auto flex items-center gap-2">
                        <template x-if="!supported"><span class="text-fg-3">Recording needs Chrome or Edge on a computer.</span></template>
                        <template x-if="supported && state === 'idle'">
                            <button type="button" class="btn btn-sm" @click="resume()"><x-icon name="mic" :size="14" /><span x-text="m.recorded ? 'Continue recording' : 'Start recording'"></span></button>
                        </template>
                        <template x-if="supported && state === 'paused'">
                            <button type="button" class="btn btn-sm" @click="resume()"><x-icon name="mic" :size="14" />Continue recording</button>
                        </template>
                        <template x-if="state !== 'finishing' && (state !== 'idle' || m.recorded)">
                            <button type="button" class="btn btn-primary btn-sm" @click="finish()"><x-icon name="sparkles" :size="14" />Stop and write minutes</button>
                        </template>
                    </span>
                </div>
                <p x-show="state === 'paused'" x-cloak class="mt-2 text-[12px] text-fg-3">Recording paused (sharing stopped). Continue, or stop to get the minutes.</p>

                {{-- Q15, như Asana: nhắc xin phép mỗi lần ghi --}}
                <template x-if="ask">
                    <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-start bg-black/55 pt-[14vh]" @click.self="ask = false" @keydown.escape.window="ask = false">
                        <section role="dialog" aria-modal="true" aria-labelledby="rec-consent-title" class="panel-slide mx-auto w-[480px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_var(--shade)]">
                            <h2 id="rec-consent-title" class="text-[15px] font-semibold">Record this meeting</h2>
                            <p class="mt-2 text-[13px] text-fg-2">Kairo records the audio of the meeting tab you pick and your microphone, then writes the minutes. In Chrome, pick the tab of your call and turn on <strong>Also share tab audio</strong>. Keep this Kairo tab open while recording.</p>
                            <label class="mt-4 flex items-start gap-2 text-[13px]">
                                <input type="checkbox" x-model="agreed" class="mt-0.5">
                                <span>I told everyone in the meeting that it is being recorded.</span>
                            </label>
                            <div class="mt-5 flex justify-end gap-2">
                                <button type="button" class="btn btn-sm" @click="ask = false">Cancel</button>
                                <button type="button" class="btn btn-primary btn-sm" :disabled="!agreed" @click="start()"><x-icon name="mic" :size="14" />Start recording</button>
                            </div>
                        </section>
                    </div>
                </template>
            </div>
        </template>
        <div x-show="m.status === 'failed'" x-cloak class="mt-6 flex items-start gap-2 rounded-lg border border-line bg-raised px-4 py-3 text-[13px]" role="alert">
            <x-icon name="circle-alert" :size="16" class="mt-0.5 text-warn" /><span class="flex-1">Kairo couldn't write the minutes: <span x-text="m.error || 'unknown error'"></span></span>
            <button type="button" x-show="m.canEdit && m.canRetry" class="btn btn-sm" @click="regenerate()"><x-icon name="rotate-ccw" :size="14" />Try again</button>
        </div>

        {{-- Biên bản: editor của Page, không tệp/ảnh (meeting không có tab Files) --}}
        <template x-if="m.page">
            <section aria-labelledby="minutes-title">
                <h2 id="minutes-title" class="{{ $group }}"><x-icon name="sparkles" :size="15" class="text-fg-3" />AI summary</h2>
                <div x-show="m.page.conflict" x-cloak role="status" class="flex shrink-0 items-center gap-2.5 mt-2 rounded-md border border-line bg-raised px-4 py-2 text-[13px]">
            <x-icon name="circle-alert" :size="16" class="shrink-0 text-warn" /><span class="flex-1">This page was changed elsewhere. Your text is not saved yet.</span>
            <button type="button" class="btn btn-sm" @click="$store.pageConflict.show(m.page)">Choose what to keep</button>
        </div>
                @include('shared.page-conflict')
                <div x-ref="minutesEd" x-data="editor(m.page, { field: 'content', text: 'contentText', label: 'Meeting minutes', placeholder: '', readOnly: !m.canEdit, files: false, code: null })">
                    <div x-show="m.canEdit && focused" x-cloak class="sticky top-0 z-10 mt-2 border-b border-line bg-bg px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
                    <div data-editor-mount x-ignore class="rte rte-page mt-2 text-[15px]"></div>
                </div>
            </section>
        </template>

        {{-- Bước 3, như Asana: việc AI gợi ý là bản nháp; sửa tên, người, hạn rồi Add hoặc Dismiss từng việc, hay Add all --}}
        <section x-show="m.suggestions.length" x-cloak aria-labelledby="suggestions-title">
            <div class="{{ $group }}">
                <h2 id="suggestions-title" class="flex items-center gap-2"><x-icon name="list-todo" :size="15" class="text-fg-3" />Suggested tasks
                    <span class="num text-fg-3" x-text="m.suggestions.length"></span></h2>
                <button type="button" x-show="m.canEdit && m.suggestions.length > 1" class="btn btn-sm ml-auto" :disabled="busy" @click="add(m.suggestions)">Add all</button>
            </div>
            <ul class="divide-y divide-line border-b border-line">
                <template x-for="s in m.suggestions" :key="s.id">
                    <li class="flex flex-wrap items-center gap-2 py-2.5">
                        <input class="input h-8 min-w-48 flex-1" x-model="s.title" :readonly="!m.canEdit" maxlength="255" aria-label="Task name">
                        <select x-show="m.project" class="input h-8 w-44" x-model="s.assignee" :disabled="!m.canEdit" aria-label="Assignee">
                            <option value="">No assignee</option>
                            <template x-for="p in m.people" :key="p.id"><option :value="String(p.id)" x-text="p.name"></option></template>
                        </select>
                        <x-date-field value="(s.due || '').slice(0, 10)" readonly="!m.canEdit" label="'Due date'" placeholder="Due date" size="h-8" class="w-40"
                               @change="s.due = $event.target.value ? $event.target.value + ((s.due || '').includes('T') ? s.due.slice(10) : '') : ''" />
                        <template x-if="m.canEdit">
                            <div class="flex items-center gap-1">
                                <button type="button" class="btn btn-primary btn-sm" :disabled="busy || !s.title.trim()" @click="add([s])">Add</button>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" :disabled="busy" @click="dismiss(s)" :aria-label="'Dismiss ' + s.title" title="Dismiss"><x-icon name="x" :size="15" /></button>
                            </div>
                        </template>
                    </li>
                </template>
            </ul>
        </section>

        {{-- Việc đã tạo từ meeting: mỗi việc một dòng có đường kẻ như Inbox --}}
        <section x-show="m.tasks.length" x-cloak aria-labelledby="made-title">
            <h2 id="made-title" class="{{ $group }}"><x-icon name="circle-check" :size="15" class="text-fg-3" />Tasks from this meeting<span class="num text-fg-3" x-text="m.tasks.length"></span></h2>
            <ul>
                <template x-for="t in m.tasks" :key="t.id">
                    <li class="flex items-center gap-3 border-b border-line py-2.5 text-[14px]">
                        <x-icon name="circle-check" :size="16" x-bind:class="t.done ? 'text-ok' : 'text-fg-3'" />
                        <a :href="t.url" class="min-w-0 flex-1 truncate hover:underline" :class="t.done && 'text-fg-3 line-through'" x-text="t.title"></a>
                        <span x-show="t.due" class="num shrink-0 text-[13px] text-fg-3" x-text="t.due"></span>
                        <template x-if="t.assignee"><x-avatar-js expr="t.assignee" :size="22" /></template>
                    </li>
                </template>
            </ul>
        </section>

        {{-- Bản chép lời chỉ đọc, thu gọn mặc định (như Show more của Asana) --}}
        <section aria-labelledby="transcript-title">
            <div class="{{ $group }}">
                <h2 id="transcript-title" class="flex items-center gap-2"><x-icon name="file-text" :size="15" class="text-fg-3" />Transcript<span class="num text-fg-3" x-show="m.transcript.length" x-text="m.transcript.length + ' lines'"></span></h2>
                <button type="button" x-show="m.transcript.length" class="btn btn-quiet btn-sm ml-auto" @click="showTranscript = !showTranscript" :aria-expanded="showTranscript" aria-controls="meeting-transcript">
                    <x-icon name="chevron-down" :size="15" x-bind:class="showTranscript && 'rotate-180'" /><span x-text="showTranscript ? 'Hide transcript' : 'Show transcript'"></span>
                </button>
            </div>
            <ol id="meeting-transcript" x-show="showTranscript" x-cloak class="space-y-2 pt-3 text-[14px]">
                <template x-for="(line, i) in m.transcript" :key="i">
                    <li class="grid grid-cols-[56px_1fr] gap-3">
                        <span class="num pt-0.5 text-[12px] text-fg-3" x-text="String(Math.floor(line.t / 60)).padStart(2, '0') + ':' + String(line.t % 60).padStart(2, '0')"></span>
                        <p><span class="font-semibold" x-text="line.s + ': '"></span><span x-text="line.x"></span></p>
                    </li>
                </template>
            </ol>
            <p x-show="!m.transcript.length" class="pt-3 text-[13px] text-fg-3">No transcript yet.</p>
        </section>
        </div></div>
        @include('shared.page-version-modal')
    </div>
</x-app-shell>
