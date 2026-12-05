{{-- Đợt 7: nút + Create bên trái ô tìm kiếm của thanh trên. Logic: modules/create.js (createMenu). Mục không có quyền thì ẩn:
     Message, Schedule meeting cần dự án mình Biên tập hoặc sở hữu, Invite cần dự án mình sở hữu. Project (Template gallery, BR03.10) và Calendar link (?add=1) chỉ là liên kết. --}}
@php
    // $choices nhận từ app-shell (App\View\Composers\AppShellComposer, rà soát H1)
    $dlg = 'fixed inset-0 z-50 bg-black/55';
    $box = 'panel-slide mx-auto mt-[10vh] w-[480px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]';
@endphp
@if ($choices !== null)
<div class="shrink-0" x-data="createMenu(@js($choices))" @quick-add.window="openTask($event.detail)">
    <x-popover panel-class="w-56 p-1">
        <x-slot:trigger>
            <button type="button" class="btn btn-primary btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Create" title="Create">
                <x-icon name="plus" :size="16" /><span class="hidden sm:inline">Create</span>
            </button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Create">
            <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); openTask()"><x-icon name="square-check" :size="17" />Task</button></li>
            <li><a role="menuitem" class="nav-item" href="{{ route('projects.create') }}"><x-icon name="folder-kanban" :size="17" />Project</a></li>
            <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); openPick('page')"><x-icon name="file-text" :size="17" />Page</button></li>
            @if ($choices)
                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); openMessage()"><x-icon name="message-square" :size="17" />Message</button></li>
                <li><button type="button" role="menuitem" class="nav-item w-full" @click="close(); $dispatch('schedule-meeting')"><x-icon name="calendar-plus" :size="17" />Schedule meeting</button></li>
            @endif
            <li><a role="menuitem" class="nav-item" href="{{ url('/calendar-sources?add=1') }}"><x-icon name="link" :size="17" />Calendar link (.ics)</a></li>
            @if (collect($choices)->contains('role', 'owner'))
                <li class="mt-1 pt-1 border-t border-line"><button type="button" role="menuitem" class="nav-item w-full" @click="close(); openPick('invite')"><x-icon name="user-plus" :size="17" />Invite</button></li>
            @endif
        </ul>
    </x-popover>

    {{-- Schedule meeting (BR11.11): hộp của view Meetings, thêm ô chọn dự án; mở tại chỗ, không rời trang --}}
    @if ($choices)
        <div x-data="meetingScheduler(@js(collect($choices)->map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']])->values()))" @schedule-meeting.window="open()">
            @include('meetings.partials.schedule-dialog', ['picker' => true])
        </div>
    @endif

    {{-- Task: thêm nhanh; việc dự án giao người sau khi tạo (BR02.09) --}}
    <div x-cloak x-show="dlg === 'task'" x-transition.opacity.duration.150ms class="{{ $dlg }}" @click.self="close()" @keydown.escape.stop="close()">
        <section role="dialog" aria-modal="true" aria-labelledby="cr-task-title" class="{{ $box }}">
            <header class="flex h-14 items-center gap-2 border-b border-line px-5">
                <h2 id="cr-task-title" class="text-[15px] font-semibold" x-text="heading"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="close()" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </header>
            <form class="flex flex-col gap-3.5 px-5 py-4" @submit.prevent="createTask()">
                <label class="flex flex-col gap-1.5"><span class="text-[13px] font-semibold text-fg-2">Title</span>
                    <input x-ref="title" x-model="task.title" class="input" maxlength="255" autocomplete="off" placeholder="What needs doing?" @input="err = ''"></label>
                <div class="grid grid-cols-2 gap-3">
                    <div class="flex flex-col gap-1.5"><span class="text-[13px] font-semibold text-fg-2">Due</span>
                        <x-date-field x-model="task.due" label="'Due'" placeholder="No due date" class="w-full" /></div>
                    <label class="flex flex-col gap-1.5"><span class="text-[13px] font-semibold text-fg-2">Project</span>
                        <select x-model="task.project" class="input" @change="task.assignee = ''">
                            <option value="">My tasks (Only me)</option>
                            <template x-for="p in projects" :key="p.id"><option :value="p.id" x-text="p.name"></option></template>
                        </select></label>
                </div>
                <label class="flex flex-col gap-1.5" x-show="task.project" x-cloak><span class="text-[13px] font-semibold text-fg-2">Assignee</span>
                    <select x-model="task.assignee" class="input">
                        <option value="">Unassigned</option>
                        <template x-for="u in people" :key="u.id"><option :value="u.id" x-text="u.name"></option></template>
                    </select></label>
                <label class="flex flex-col gap-1.5"><span class="text-[13px] font-semibold text-fg-2">Description</span>
                    <textarea x-model="task.description" rows="2" class="input h-auto py-2 text-[13px]" placeholder="Add details or a link (optional)"></textarea></label>
                <label class="flex items-center gap-2.5 text-[13px] text-fg-2"><input type="checkbox" x-model="task.milestone" class="size-4 accent-[var(--accent)]"><x-icon name="diamond" :size="14" class="text-fg-3" />Milestone</label>
                <p x-show="err && dlg" x-cloak role="alert" class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span x-text="err"></span></p>
                <div class="flex items-center justify-end gap-2">
                    <button type="button" class="btn btn-quiet" @click="close()">Cancel</button>
                    <button type="submit" class="btn btn-primary" :disabled="busy"><span x-text="busy ? 'Creating…' : 'Create task'"></span></button>
                </div>
            </form>
        </section>
    </div>

    {{-- Chọn nơi: Page (My tasks hoặc dự án mình Biên tập/Chủ), Invite (dự án mình Chủ) --}}
    <div x-cloak x-show="dlg === 'pick'" x-transition.opacity.duration.150ms class="{{ $dlg }}" @click.self="close()" @keydown.escape.stop="close()">
        <section role="dialog" aria-modal="true" aria-labelledby="cr-pick-title" class="{{ $box }} !w-[380px]">
            <header class="flex h-14 items-center gap-2 border-b border-line px-5">
                <h2 id="cr-pick-title" class="text-[15px] font-semibold" x-text="kind === 'invite' ? 'Invite to which project?' : 'Create the page in'"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="close()" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </header>
            <ul class="max-h-[50vh] overflow-y-auto p-2">
                <li x-show="kind === 'page'"><button type="button" class="nav-item w-full" :disabled="busy" @click="choose(null)"><x-icon name="list-checks" :size="17" />My tasks (Only me)</button></li>
                <template x-for="p in pickList" :key="p.id">
                    <li><button type="button" class="nav-item w-full" :disabled="busy" @click="choose(p.id)"><span class="dot-route" :data-route="p.route"></span><span class="truncate" x-text="p.name"></span></button></li>
                </template>
            </ul>
            <p x-show="err && dlg" x-cloak role="alert" class="px-5 pb-3 text-[12px] text-danger" x-text="err"></p>
        </section>
    </div>

    {{-- Message: khung soạn như Asana "Draft message", nằm đầu thanh thẻ dưới góc phải (shared/dock, #dock-draft) cạnh thẻ đồng hồ;
         người được @mention nhận email như hiện có --}}
    <template x-teleport="#dock-draft"><div class="contents"><template x-if="msg"><form role="dialog" aria-label="Draft message" @submit.prevent="sendMessage()" @keydown.escape.stop="msg = null"
          class="pointer-events-auto flex flex-col rounded-t-lg border border-b-0 border-line-strong bg-panel shadow-[0_-8px_30px_-8px_var(--shade)] max-w-[calc(100vw-1rem)]"
          :class="msg?.min ? 'w-[300px]' : msg?.big ? 'w-[720px] h-[70vh]' : 'w-[440px]'">
        <header class="flex h-12 shrink-0 items-center gap-1 border-b border-line px-3.5">
            <h2 class="text-[13px] font-semibold">Draft message</h2>
            <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="msg.min = !msg.min" :aria-label="msg?.min ? 'Restore' : 'Minimize'" :title="msg?.min ? 'Restore' : 'Minimize'"><x-icon name="chevron-down" :size="15" x-bind:class="msg?.min && 'rotate-180'" /></button>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" x-show="!msg?.min" @click="msg.big = !msg.big" :aria-label="msg?.big ? 'Smaller' : 'Expand'" :title="msg?.big ? 'Smaller' : 'Expand'"><x-icon name="maximize-2" :size="14" /></button>
            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="msg = null" aria-label="Close" title="Close"><x-icon name="x" :size="15" /></button>
        </header>
        <div x-show="!msg?.min" class="flex min-h-0 flex-1 flex-col gap-2 p-3.5">
            <label class="flex items-center gap-2 text-[13px]"><span class="w-12 shrink-0 font-semibold text-fg-3">To</span>
                <select x-ref="to" x-model="msg.to" class="input h-8 flex-1" @change="err = ''">
                    <option value="">Choose a project</option>
                    <template x-for="p in projects" :key="p.id"><option :value="p.id" x-text="p.name"></option></template>
                </select></label>
            <input x-ref="subject" x-model="msg.subject" class="input h-8" maxlength="255" placeholder="Add subject" aria-label="Subject" autocomplete="off" @input="err = ''">
            {{-- 2026-11-30: thân soạn bằng editor như trả lời (đậm, danh sách, link, "/" menu, @ thành viên của dự án đã chọn); không đính tệp --}}
            <div class="flex min-h-0 flex-1 flex-col gap-2"
                 x-data="editor(msg, { field: 'body', html: true, files: false, label: 'Message', submit: () => sendMessage(),
                         people: (q) => (to?.people ?? []).filter((u) => u.name.toLowerCase().includes((q || '').toLowerCase())).slice(0, 8).map((u) => ({ key: 'p:' + u.name, label: u.name, id: String(u.id), person: true })),
                         placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : 'Write a message, or @mention a teammate' })"
                 @focusin="focused = true" @focusout="leave($event)" @input="err = ''">
                <div class="relative flex min-h-24 flex-1 flex-col rounded-lg border border-line-strong bg-bg transition-colors focus-within:border-accent">
                    <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true, 'comment' => true])</div>
                    <div data-editor-mount x-ignore class="rte min-h-20 flex-1 cursor-text overflow-y-auto px-3 py-2 text-[13px]" :class="msg?.big ? 'max-h-none' : 'max-h-60'"></div>
                </div>
                <p x-show="err && !dlg" x-cloak role="alert" class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span x-text="err"></span></p>
                <div class="flex items-center gap-2">
                    <button type="button" class="btn btn-quiet btn-icon btn-sm text-fg-3" @mousedown.prevent @click="run((c) => c.insertContent('@'))" aria-label="Mention a teammate" title="Mention a teammate"><x-icon name="at-sign" :size="15" /></button>
                    <span class="text-[11px] text-fg-3">Ctrl+Enter to send</span>
                    <button type="submit" class="btn btn-primary btn-sm ml-auto" :disabled="busy">Send</button>
                </div>
            </div>
        </div>
    </form></template></div></template>
</div>
@endif
