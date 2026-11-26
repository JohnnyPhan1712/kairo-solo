{{-- 2026-11-26, một meeting như Asana: tên, giờ, dự án; biên bản AI (Page, sửa được, không có History, Comments); "Show more"
     mở chi tiết và bản chép lời chỉ đọc. Logic ở modules/meetings.js (meetingPage). --}}
<x-app-shell :title="$meeting['title']" :active="$meeting['project'] ? 'project:'.$meeting['project']['id'] : 'my-tasks'">
    <div class="mx-auto w-full max-w-[848px] px-6 pb-24" x-data="meetingPage(@js($meeting), @js($projects))">
        <div class="flex items-center gap-2 pt-6">
            <a :href="back" class="btn btn-quiet btn-sm"><x-icon name="arrow-left" :size="15" /><span x-text="m.project ? m.project.name : 'My tasks'"></span></a>
            <span class="ml-auto text-[12px] text-fg-3" x-show="saving" role="status">Saving…</span>
            <template x-if="m.canDelete">
                <button type="button" class="btn btn-quiet btn-sm" @click="remove()"><x-icon name="trash-2" :size="15" />Delete</button>
            </template>
        </div>

        <h1 class="mt-3 text-[28px] font-medium leading-tight" x-text="m.title"></h1>
        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-[13px] text-fg-3">
            <span class="flex items-center gap-1.5"><x-icon name="calendar-days" :size="15" /><span x-text="m.when"></span></span>
            <label class="flex items-center gap-1.5"><x-icon name="folder-kanban" :size="15" /><span class="sr-only">Project</span>
                <select class="input h-8 w-60" :disabled="!m.canEdit" @change="setProject($event.target.value)">
                    <option value="" :selected="!m.project" :disabled="!m.canPrivate">Private (only me)</option>
                    <template x-if="m.project && !projects.some((p) => p.id === m.project.id)"><option :value="m.project.id" selected x-text="m.project.name"></option></template>
                    <template x-for="p in projects" :key="p.id"><option :value="p.id" :selected="m.project?.id === p.id" x-text="p.name"></option></template>
                </select>
            </label>
        </div>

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
                    <div class="fixed inset-0 z-50 grid place-items-start bg-black/55 pt-[14vh]" @click.self="ask = false" @keydown.escape.window="ask = false">
                        <section role="dialog" aria-modal="true" aria-labelledby="rec-consent-title" class="panel-slide mx-auto w-[480px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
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
            <section class="mt-8" aria-labelledby="minutes-title">
                <div class="flex items-center gap-2">
                    <h2 id="minutes-title" class="flex items-center gap-2 text-[13px] font-semibold text-fg-3"><x-icon name="sparkles" :size="15" />AI summary</h2>
                    <button type="button" x-show="m.canEdit && m.status === 'ready' && m.transcript.length" class="btn btn-quiet btn-sm ml-auto" @click="regenerate()"><x-icon name="refresh-cw" :size="14" />Regenerate</button>
                </div>
                <div x-data="editor(m.page, { field: 'content', text: 'contentText', label: 'Meeting minutes', placeholder: '', readOnly: !m.canEdit, files: false, code: null })">
                    <div x-show="m.canEdit && focused" x-cloak class="sticky top-0 z-10 mt-2 border-b border-line bg-bg px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
                    <div data-editor-mount x-ignore class="rte rte-page mt-2 text-[15px]"></div>
                </div>
            </section>
        </template>

        {{-- Bước 3, như Asana: việc AI gợi ý là bản nháp; sửa tên, người, hạn rồi Add hoặc Dismiss từng việc, hay Add all --}}
        <section x-show="m.suggestions.length || m.tasks.length" x-cloak class="mt-10" aria-labelledby="suggestions-title">
            <div class="flex items-center gap-2">
                <h2 id="suggestions-title" class="flex items-center gap-2 text-[13px] font-semibold text-fg-3"><x-icon name="list-todo" :size="15" />Suggested tasks
                    <span class="num" x-show="m.suggestions.length" x-text="m.suggestions.length"></span></h2>
                <button type="button" x-show="m.canEdit && m.suggestions.length > 1" class="btn btn-sm ml-auto" :disabled="busy" @click="add(m.suggestions)">Add all</button>
            </div>
            <ul x-show="m.suggestions.length" class="mt-2 divide-y divide-line rounded-lg border border-line">
                <template x-for="s in m.suggestions" :key="s.id">
                    <li class="flex flex-wrap items-center gap-2 px-3 py-2">
                        <input class="input h-8 min-w-48 flex-1" x-model="s.title" :readonly="!m.canEdit" maxlength="255" aria-label="Task name">
                        <select x-show="m.project" class="input h-8 w-44" x-model="s.assignee" :disabled="!m.canEdit" aria-label="Assignee">
                            <option value="">No assignee</option>
                            <template x-for="p in m.people" :key="p.id"><option :value="String(p.id)" x-text="p.name"></option></template>
                        </select>
                        <input type="date" class="input h-8 w-40" :value="(s.due || '').slice(0, 10)" :readonly="!m.canEdit" aria-label="Due date"
                               @change="s.due = $event.target.value ? $event.target.value + (s.due.includes('T') ? s.due.slice(10) : '') : ''">
                        <template x-if="m.canEdit">
                            <div class="flex items-center gap-1">
                                <button type="button" class="btn btn-primary btn-sm" :disabled="busy || !s.title.trim()" @click="add([s])">Add</button>
                                <button type="button" class="btn btn-quiet btn-icon btn-sm" :disabled="busy" @click="dismiss(s)" :aria-label="'Dismiss ' + s.title" title="Dismiss"><x-icon name="x" :size="15" /></button>
                            </div>
                        </template>
                    </li>
                </template>
            </ul>
            <template x-if="m.tasks.length">
                <div class="mt-4">
                    <p class="text-[12px] font-semibold text-fg-3">Tasks from this meeting</p>
                    <ul class="mt-1 space-y-1 text-[14px]">
                        <template x-for="t in m.tasks" :key="t.id">
                            <li class="flex items-center gap-2"><x-icon name="circle-check" :size="15" x-bind:class="t.done ? 'text-ok' : 'text-fg-3'" /><a :href="t.url" class="hover:underline" x-text="t.title"></a></li>
                        </template>
                    </ul>
                </div>
            </template>
        </section>

        {{-- Show more: chi tiết và bản chép lời (chỉ đọc), như Asana --}}
        <button type="button" class="btn btn-quiet btn-sm mt-8" @click="more = !more" :aria-expanded="more" aria-controls="meeting-more">
            <x-icon name="chevron-down" :size="15" x-bind:class="more && 'rotate-180'" /><span x-text="more ? 'Show less' : 'Show more'"></span>
        </button>
        <div id="meeting-more" x-show="more" x-cloak class="mt-3 space-y-6">
            <dl class="grid grid-cols-[120px_1fr] gap-x-4 gap-y-2 text-[13px]">
                <dt class="text-fg-3">Recorded by</dt><dd x-text="m.by"></dd>
                <template x-if="m.organizer"><dt class="text-fg-3">Organizer</dt></template>
                <template x-if="m.organizer"><dd x-text="m.organizer"></dd></template>
                <template x-if="m.link"><dt class="text-fg-3">Meeting link</dt></template>
                <template x-if="m.link"><dd><a :href="m.link" target="_blank" rel="noopener noreferrer" class="text-accent underline" x-text="m.link"></a></dd></template>
                <template x-if="m.attendees.length"><dt class="text-fg-3">Attendees</dt></template>
                <template x-if="m.attendees.length"><dd x-text="m.attendees.join(', ')"></dd></template>
            </dl>
            <section aria-labelledby="transcript-title">
                <h2 id="transcript-title" class="text-[13px] font-semibold text-fg-3">Transcript</h2>
                <ol class="mt-2 space-y-2 text-[14px]">
                    <template x-for="(line, i) in m.transcript" :key="i">
                        <li class="grid grid-cols-[56px_1fr] gap-3">
                            <span class="num pt-0.5 text-[12px] text-fg-3" x-text="String(Math.floor(line.t / 60)).padStart(2, '0') + ':' + String(line.t % 60).padStart(2, '0')"></span>
                            <p><span class="font-semibold" x-text="line.s + ': '"></span><span x-text="line.x"></span></p>
                        </li>
                    </template>
                </ol>
                <p x-show="!m.transcript.length" class="mt-2 text-[13px] text-fg-3">No transcript yet.</p>
            </section>
        </div>
    </div>
</x-app-shell>
