{{-- BR03.07: trang soạn bài cập nhật trạng thái, toàn màn hình như Asana (màu Kairo). Trái: bài (tiêu đề, Status, Draft collaborators,
     Owner, Dates, Summary, Next steps, mục nổi bật); phải: Build your update (Previous update, Highlights, Drafts). Tự lưu.
     Alpine: statusDraft (modules/status-draft.js), $store.overview (modules/projects.js). --}}
@php
    $chip = 'proj-status inline-flex h-6 shrink-0 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold';
    $statuses = ['on_track' => 'On track', 'at_risk' => 'At risk', 'off_track' => 'Off track', 'on_hold' => 'On hold', 'complete' => 'Complete', 'dropped' => 'Dropped'];
    $label = 'w-40 shrink-0 text-[12px] text-fg-3';
    $menuItem = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $editing = (bool) $draft['update'];
@endphp
<x-app-shell :title="($editing ? 'Edit status update' : 'Status update').' · '.$project->name" :bare="true">
    <x-slot:panel></x-slot:panel>
    <script>window.taskState = @js($state);</script>
    <div class="flex h-full flex-col" data-route="{{ $project->route_color }}" x-data="statusDraft(@js($draft), @js(['id' => $project->id, 'name' => $project->name, 'due' => $project->due_date?->toDateString()]), @js($counts), @js($reminder))"
         @keydown.escape.window="!share && !$event.defaultPrevented && !$event.target.closest('input, textarea, [contenteditable], [role=dialog]') && go('/projects/' + code)">
        <header class="flex min-h-20 shrink-0 flex-wrap items-center gap-x-4 gap-y-2 border-b border-line px-6 py-3 text-[13px]">
            <nav aria-label="Breadcrumb" class="flex min-w-0 items-center gap-2 text-[14px]">
                <span class="dot-route"></span><a href="{{ route('projects.show', $project) }}" class="truncate text-fg-2 hover:text-fg hover:underline" @click.prevent="go($el.href)">{{ $project->name }}</a>
                <x-icon name="chevron-right" :size="15" class="shrink-0 text-fg-3" /><h1 class="shrink-0 font-medium">Status update</h1>
            </nav>
            <div class="ml-auto flex flex-wrap items-center gap-x-4 gap-y-2">
                @unless ($editing)
                    <label class="flex items-center gap-2 text-fg-2"><input type="checkbox" role="switch" class="switch" :checked="reminder" @change="remind($event.target.checked)">Remind me to update every Friday</label>
                    <span class="h-5 w-px bg-line" aria-hidden="true"></span>
                    <span class="flex items-center gap-1.5 text-fg-2" title="Only members of this project can see it"><x-icon name="lock" :size="13" />Private</span>
                    <span class="h-5 w-px bg-line" aria-hidden="true"></span>
                    <span class="text-[12px] text-fg-2"><b x-text="notified"></b> will be notified</span>
                    <button type="button" class="btn" @click="share = true"><x-icon name="plus" :size="15" />Add recipients</button>
                @endunless
                <button type="button" class="btn btn-primary" :disabled="busy" @click="post()">{{ $editing ? 'Save changes' : 'Post' }}</button>
                @if ($draft['mine'])
                    <x-popover panel-class="w-64 p-1" align="right">
                        <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="18" /></button></x-slot:trigger>
                        <div x-data="{ sure: false }">
                            <button type="button" x-show="!sure" class="{{ $menuItem }} text-danger" @click="sure = true"><x-icon name="trash-2" :size="15" />{{ $editing ? 'Discard changes' : 'Delete draft' }}</button>
                            <div x-show="sure" x-cloak class="p-2 text-[13px]">
                                <p>{{ $editing ? 'Discard what you changed? The posted update stays as it is.' : 'Delete this draft? This cannot be undone.' }}</p>
                                <div class="mt-3 flex justify-end gap-2"><x-btn size="sm" @click="sure = false">Cancel</x-btn><x-btn variant="danger" size="sm" @click="discard()">{{ $editing ? 'Discard' : 'Delete' }}</x-btn></div>
                            </div>
                        </div>
                    </x-popover>
                @endif
            </div>
        </header>

        <div class="flex min-h-0 flex-1 max-lg:flex-col max-lg:overflow-y-auto">
            <div class="min-h-0 min-w-0 flex-1 overflow-y-auto max-lg:overflow-visible" :class="over && 'bg-accent-soft'"
                 @dragover.prevent="over = true" @dragleave.self="over = false" @drop.prevent="over = false; add($event.dataTransfer.getData('text/plain'))">
                <div x-ref="body" class="mx-auto w-full max-w-[600px] px-3 pt-10 pb-24">
                    <input class="-ml-3 w-full rounded-lg border border-transparent bg-transparent px-3 py-1.5 text-[24px] font-semibold tracking-tight placeholder:text-fg-3 hover:border-line focus:border-accent focus:outline-none" x-model="f.title" maxlength="255" :placeholder="placeholder" aria-label="Title">

                    <div class="mt-5 flex flex-col gap-2 text-[13px]">
                        <div class="flex min-h-8 items-center">
                            <span class="{{ $label }}">Status <span class="text-danger" aria-hidden="true">*</span></span>
                            <x-popover panel-class="w-48 p-1.5">
                                <x-slot:trigger>
                                    <button type="button" class="{{ $chip }}" :data-status="f.status" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Status: ' + overview.labels[f.status]"><span class="size-2 rounded-full bg-current"></span><span x-text="overview.labels[f.status]"></span></button>
                                </x-slot:trigger>
                                <ul role="menu" aria-label="Status" class="flex flex-col gap-0.5">
                                    @foreach ($statuses as $k => $name)
                                        <li><button type="button" role="menuitemradio" :aria-checked="f.status === '{{ $k }}'" class="flex w-full rounded-md px-1.5 py-1 hover:bg-hover" @click="f.status = '{{ $k }}'; close()"><span class="{{ $chip }}" data-status="{{ $k }}"><span class="size-2 rounded-full bg-current"></span>{{ $name }}</span></button></li>
                                    @endforeach
                                </ul>
                            </x-popover>
                        </div>
                        @unless ($editing)
                            <div class="flex min-h-8 items-center">
                                <span class="{{ $label }} flex items-center gap-1.5">Draft collaborators<span title="They can see, edit and post this draft"><x-icon name="info" :size="13" /></span></span>
                                <div class="flex items-center gap-1">
                                    <x-avatar-js expr="draft.by" :size="24" />
                                    <template x-for="id in collaborators" :key="id"><x-avatar-js expr="person(id)" :size="24" /></template>
                                    @if ($draft['mine'])
                                        <x-popover panel-class="max-h-72 w-64 overflow-y-auto p-1">
                                            <x-slot:trigger>
                                                <button type="button" class="flex items-center gap-1 rounded-md px-1 py-0.5 text-fg-3 hover:bg-hover hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Add draft collaborators" title="Add draft collaborators">
                                                    <template x-for="i in Math.max(0, 2 - collaborators.length)" :key="i"><span class="grid size-6 place-items-center rounded-full border border-dashed border-line-strong"><x-icon name="user" :size="13" /></span></template>
                                                    <x-icon name="plus" :size="15" />
                                                </button>
                                            </x-slot:trigger>
                                            <ul role="menu" aria-label="Draft collaborators">
                                                <template x-for="m in workers" :key="m.id">
                                                    <li><button type="button" role="menuitemcheckbox" :aria-checked="collaborators.includes(m.id)" class="{{ $menuItem }}" @click="collaborate(m.id)"><x-avatar-js expr="m.name" :size="20" /><span class="truncate" x-text="m.name"></span><x-icon name="check" :size="14" class="ml-auto" x-show="collaborators.includes(m.id)" /></button></li>
                                                </template>
                                                <li x-show="!workers.length" class="px-2 py-1.5 text-[12px] text-fg-3">No other editors in this project</li>
                                            </ul>
                                        </x-popover>
                                    @endif
                                </div>
                            </div>
                        @endunless
                        <div class="flex min-h-8 items-center" x-show="f.fields.includes('owner')"><span class="{{ $label }}">Owner</span><span x-text="owner"></span></div>
                        <div class="flex min-h-8 items-center" x-show="f.fields.includes('dates')"><span class="{{ $label }}">Dates</span><span x-text="due || 'No due date'" :class="!due && 'text-fg-3'"></span></div>
                    </div>
                    <div class="mt-2 flex flex-col items-start gap-2 text-[12px]">
                        <x-popover panel-class="w-48 p-1" stay>
                            <x-slot:trigger><button type="button" class="-ml-2 flex h-7 items-center gap-1 rounded-md px-2 font-semibold hover:bg-hover" @click="toggle()" :aria-expanded="open" aria-haspopup="menu">Show or hide fields<x-icon name="chevron-down" :size="13" /></button></x-slot:trigger>
                            <div role="group" aria-label="Fields">
                                @foreach (['owner' => 'Owner', 'dates' => 'Dates'] as $k => $name)
                                    <label class="{{ $menuItem }}"><input type="checkbox" class="accent-[var(--accent)]" value="{{ $k }}" x-model="f.fields">{{ $name }}</label>
                                @endforeach
                            </div>
                        </x-popover>
                        <button type="button" class="-ml-2 flex h-7 items-center gap-1.5 rounded-md px-2 font-semibold text-fg-3 hover:bg-hover hover:text-fg" @click="$refs.body.querySelector('[data-editor-pick]').click()"><x-icon name="paperclip" :size="14" />Add attachment</button>
                    </div>

                    @foreach (['summary' => ['Summary', 'How\\\'s this project going?'], 'next' => ['Next steps', 'What\\\'s next for the team?']] as $k => [$name, $hint])
                        <section class="mt-8" aria-labelledby="sd-{{ $k }}">
                            <h2 id="sd-{{ $k }}" class="text-[20px] font-semibold tracking-tight">{{ $name }}</h2>
                            <div class="relative mt-1 border-b border-line transition-colors focus-within:border-accent"
                                 x-data="editor(f, { field: '{{ $k }}', html: true, label: '{{ $name }}', code, owner: () => st.project(code), placeholder: '{{ $hint }}' })"
                                 @focusin="focused = true" @focusout="leave($event)">
                                <div data-editor-mount x-ignore class="rte min-h-10 cursor-text py-2 text-[14px]"></div>
                                <div x-show="focused" x-cloak class="border-t border-line py-1">@include('shared.editor-bar', ['compact' => true])</div>
                            </div>
                        </section>
                    @endforeach

                    @include('projects.partials.status-highlights', ['list' => 'highlights', 'edit' => true, 'project' => 'code'])
                    <div aria-hidden="true"></div>
                </div>
            </div>

            <aside class="flex w-[368px] shrink-0 flex-col border-l border-line max-lg:w-full max-lg:border-l-0 max-lg:border-t" aria-labelledby="sd-build">
                <div class="border-b border-line px-6 pt-6 pb-2">
                    <h2 id="sd-build" class="mb-4 text-[24px] font-semibold tracking-tight">Build your update</h2>
                    <div role="tablist" aria-label="Build your update" class="-ml-2 flex gap-1 text-[14px]">
                        <template x-for="[k, name] in [['previous', 'Previous update'], ['highlights', 'Highlights'], ['drafts', 'Drafts']]" :key="k">
                            <button type="button" role="tab" :id="'sd-tab-' + k" aria-controls="sd-tabpanel" class="h-8 rounded-md px-2 font-medium" :class="tab === k ? 'bg-accent-soft text-accent-text' : 'text-fg-2 hover:bg-hover'" :aria-selected="tab === k" @click="tab = k" x-text="name"></button>
                        </template>
                    </div>
                </div>
                <div id="sd-tabpanel" role="tabpanel" tabindex="0" :aria-labelledby="'sd-tab-' + tab" class="min-h-0 flex-1 overflow-y-auto px-6 py-6 max-lg:overflow-visible">
                    <template x-if="tab === 'previous'">
                        <div>
                            <p x-show="!previous" class="text-[13px] text-fg-3">No earlier update yet. The last one you post shows here.</p>
                            <template x-if="previous">
                                <article>
                                    <h3 class="text-[18px] font-semibold" x-text="previous.title"></h3>
                                    <p class="mt-1 flex flex-wrap items-center gap-1.5 text-[12px] text-fg-3">Published by <x-avatar-js expr="previous.by" :size="18" /><span class="text-fg" x-text="previous.by"></span><span x-text="'· ' + $store.statusHl.ago(previous.at)"></span></p>
                                    <dl class="mt-4 grid grid-cols-[140px_1fr] items-center gap-y-3 text-[13px]">
                                        <dt class="text-[12px] text-fg-3">Status</dt><dd><span class="{{ $chip }}" :data-status="previous.status"><span class="size-2 rounded-full bg-current"></span><span x-text="overview.labels[previous.status]"></span></span></dd>
                                        <dt class="text-[12px] text-fg-3">Project</dt><dd class="flex items-center gap-1.5"><span class="dot-route"></span><span x-text="project.name"></span></dd>
                                        <dt class="text-[12px] text-fg-3">Owner</dt><dd x-text="owner"></dd>
                                    </dl>
                                    <div class="rte cmt mt-5 break-words text-[14px]" x-html="previous.body" x-effect="$nextTick(() => window.kairoTex($el, previous.body))"></div>
                                    @include('projects.partials.status-highlights', ['list' => 'previous.highlights', 'project' => 'code'])
                                </article>
                            </template>
                        </div>
                    </template>
                    <template x-if="tab === 'highlights'">
                        <div class="flex flex-col gap-4">
                            <p class="text-[12px] text-fg-3">Drag a highlight into your update, or use Add to update.</p>
                            @foreach (['milestones' => 'milestone', 'tasks' => 'task'] as $kind => $one)
                                <section class="group/card relative cursor-grab rounded-lg border border-line bg-panel p-3 hover:border-line-strong" draggable="true" @dragstart="$event.dataTransfer.setData('text/plain', '{{ $kind }}')" aria-label="{{ ucfirst($kind) }}">
                                    <div class="flex items-center gap-2 text-[13px]">
                                        <span class="font-medium" x-text="((n) => n + ' {{ $one }}' + (n === 1 ? '' : 's'))(counts.{{ $kind }}[picks.{{ $kind }}.state][picks.{{ $kind }}.weeks])"></span>
                                        <x-popover panel-class="w-36 p-1">
                                            <x-slot:trigger><button type="button" class="flex items-center gap-1 text-[12px] font-semibold text-fg-3 hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><span x-text="picks.{{ $kind }}.state"></span><x-icon name="chevron-down" :size="13" /></button></x-slot:trigger>
                                            <ul role="menu" aria-label="Which {{ $kind }}">@foreach (['completed', 'overdue', 'upcoming'] as $s)<li><button type="button" role="menuitemradio" :aria-checked="picks.{{ $kind }}.state === '{{ $s }}'" class="{{ $menuItem }}" @click="picks.{{ $kind }}.state = '{{ $s }}'; close()">{{ $s }}</button></li>@endforeach</ul>
                                        </x-popover>
                                        <x-popover panel-class="w-32 p-1" align="right" class="ml-auto">
                                            <x-slot:trigger><button type="button" class="flex items-center gap-1 text-[12px] font-semibold text-fg-3 hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><span x-text="picks.{{ $kind }}.weeks + (picks.{{ $kind }}.weeks === 1 ? ' week' : ' weeks')"></span><x-icon name="chevron-down" :size="13" /></button></x-slot:trigger>
                                            <ul role="menu" aria-label="Time span">@foreach ([1, 2, 3, 4] as $w)<li><button type="button" role="menuitemradio" :aria-checked="picks.{{ $kind }}.weeks === {{ $w }}" class="{{ $menuItem }}" @click="picks.{{ $kind }}.weeks = {{ $w }}; close()">{{ $w }} {{ $w === 1 ? 'week' : 'weeks' }}</button></li>@endforeach</ul>
                                        </x-popover>
                                    </div>
                                    @foreach ([60, 78] as $w)<div class="mt-3 flex items-center gap-2 text-ok" aria-hidden="true"><x-icon :name="$kind === 'milestones' ? 'diamond' : 'circle'" :size="15" class="fill-current" /><span class="h-1 rounded bg-line-strong" style="width: {{ $w }}%"></span></div>@endforeach
                                    <button type="button" class="btn btn-sm absolute inset-x-3 bottom-3 opacity-0 group-hover/card:opacity-100 focus-visible:opacity-100" @click="add('{{ $kind }}')" aria-label="Add {{ $kind }} to update">Add to update</button>
                                </section>
                            @endforeach
                            @foreach (['incomplete_assignee' => 'Incomplete tasks by assignee', 'completed_assignee' => 'Completed tasks by assignee', 'incomplete_section' => 'Incomplete tasks by section'] as $kind => $name)
                                <section class="group/card relative cursor-grab rounded-lg border border-line bg-panel p-3 hover:border-line-strong" draggable="true" @dragstart="$event.dataTransfer.setData('text/plain', '{{ $kind }}')" aria-label="{{ $name }}">
                                    <p class="text-[13px] font-medium">{{ $name }}</p>
                                    <div class="mt-3 flex h-16 items-end justify-around border-y border-line" aria-hidden="true">
                                        @foreach ([60, 55, 48, 42, 34, 30, 22] as $h)<span class="flex flex-col items-center text-fg-3"><span class="size-2.5 rounded-full border-2 border-current bg-panel"></span><span class="w-1 bg-current opacity-50" style="height: {{ $h - 14 }}px"></span></span>@endforeach
                                    </div>
                                    <button type="button" class="btn btn-sm absolute inset-x-3 bottom-3 opacity-0 group-hover/card:opacity-100 focus-visible:opacity-100" @click="add('{{ $kind }}')" aria-label="Add {{ lcfirst($name) }} to update">Add to update</button>
                                </section>
                            @endforeach
                        </div>
                    </template>
                    <template x-if="tab === 'drafts'">
                        <ul class="flex flex-col gap-3">
                            <template x-for="d in overview.drafts" :key="d.id">
                                <li><a :href="'/status-drafts/' + d.id" @click.prevent="d.id === draft.id || go($el.href)" :aria-current="d.id === draft.id" class="flex flex-col items-start gap-2 rounded-lg border bg-panel p-3 hover:border-line-strong" :class="d.id === draft.id ? 'border-accent' : 'border-line'">
                                    <span class="flex w-full min-w-0 items-center gap-2"><span class="{{ $chip }}" :data-status="d.status"><span class="size-2 rounded-full bg-current"></span><span x-text="overview.labels[d.status]"></span></span><span class="truncate text-[13px] font-semibold" x-text="d.title || placeholder"></span></span>
                                    <span class="text-[12px] text-fg-3" x-text="'Edited ' + $store.statusHl.ago(d.id === draft.id ? at : d.at)"></span>
                                    <span class="flex items-center gap-1.5 text-[12px] text-fg-3">Created by <x-avatar-js expr="d.by" :size="18" /><span x-text="d.by"></span></span>
                                </a></li>
                            </template>
                            <li x-show="!overview.drafts.length" class="text-[13px] text-fg-3">No drafts</li>
                        </ul>
                    </template>
                </div>
            </aside>
        </div>
        <div @keydown.escape.window="share = false">@include('projects.partials.share', ['project' => $project])</div>
    </div>
</x-app-shell>
