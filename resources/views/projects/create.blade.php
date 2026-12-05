{{-- BR03.10: Template gallery và các bước tạo dự án, toàn màn hình như Asana (màu Kairo): gallery (mẫu của mình, Import, Blank project) ›
     New project (tên, màu, ngày làm việc, mời người) › Choose views; hoặc xem một mẫu › New project; hoặc Import CSV (BR13.15).
     Alpine: newProject (modules/projects.js). --}}
@php
    $label = 'text-[12px] font-semibold text-fg-2';
    $top = 'flex h-16 shrink-0 items-center gap-2 px-6';
@endphp
<x-app-shell title="New project" :bare="true">
    <x-slot:panel></x-slot:panel>
    <div class="flex h-full flex-col" x-data="newProject(@js($templates), @js(auth()->user()->name))"
         @keydown.escape.window="/^(t|$)/.test(step) && !$event.defaultPrevented && !$event.target.closest('input, select, textarea, [role=menu]') && (location.href = @js($back))">

        {{-- Gallery --}}
        <template x-if="step === ''">
            <div class="flex min-h-0 flex-1 flex-col">
                <header class="{{ $top }} border-b border-line">
                    <h1 class="mr-auto text-[20px] font-semibold outline-none" tabindex="-1">Template gallery</h1>
                    <button type="button" class="btn" @click="go('import')"><x-icon name="file-up" :size="15" />Import</button>
                    <button type="button" class="btn btn-primary ml-1" @click="go('blank')"><x-icon name="plus" :size="15" />Blank project</button>
                    @include('projects.partials.create-close')
                </header>
                <div class="min-h-0 flex-1 overflow-y-auto">
                    <div class="mx-auto max-w-[1072px] px-6 py-10">
                        <h2 class="text-[24px]">Your templates</h2>
                        <p class="mt-1 text-[14px] text-fg-2">Quick access to templates you've built or previously used to start work</p>
                        <ul class="mt-8 grid grid-cols-3 gap-6 max-lg:grid-cols-2 max-sm:grid-cols-1">
                            <template x-for="t in templates" :key="t.id">
                                <li>
                                    <button type="button" class="group/tpl flex h-90 w-full flex-col overflow-hidden rounded-xl border border-line pl-8 text-left transition-colors hover:border-accent hover:bg-accent-soft focus-visible:border-accent" @click="go('t' + t.id)">
                                        <span class="mt-8 block h-46 w-full overflow-hidden rounded-tl-lg border-t border-l border-line bg-panel [mask-image:linear-gradient(#000_55%,transparent)]" aria-hidden="true">
                                            <span class="flex h-11 items-center gap-2 border-b border-line px-3 text-[15px]"><span class="grid size-6 place-items-center rounded bg-fg-2 text-bg"><x-icon name="list" :size="15" /></span><span class="truncate" x-text="t.name"></span></span>
                                            <template x-for="p in t.preview.slice(0, 2)" :key="p.name">
                                                <span class="block px-3">
                                                    <span class="flex h-8 items-center gap-1.5 text-[12px] font-semibold"><x-icon name="chevron-down" :size="13" class="text-fg-3" /><span class="truncate" x-text="p.name"></span></span>
                                                    <template x-for="(r, i) in p.rows" :key="i"><span class="flex h-8 items-center gap-2 border-t border-line text-[12px] text-fg-2"><x-icon-js expr="r.milestone ? 'diamond' : 'circle-check'" :size="14" class="text-fg-3" /><span class="truncate" x-text="r.title"></span></span></template>
                                                </span>
                                            </template>
                                        </span>
                                        <span class="mt-5 block max-w-full truncate pr-8 text-[15px] font-semibold" x-text="t.name"></span>
                                        <span class="mt-1 block max-w-full truncate pr-8 text-[13px] text-fg-3" x-text="summary(t)"></span>
                                        <span class="mt-auto flex w-full items-center pr-8 pb-7"><span class="flex items-center gap-1.5 rounded bg-hover px-2 py-1 text-[13px] text-fg-2"><x-icon name="history" :size="14" /><span x-text="used(t)"></span></span><span class="ml-auto"><x-avatar :name="auth()->user()->name" :size="28" /></span></span>
                                    </button>
                                </li>
                            </template>
                            <li class="flex h-90 flex-col items-center justify-center gap-3 rounded-xl border border-line bg-panel px-8 text-center">
                                <x-icon name="pencil" :size="40" class="mb-3 text-fg-2" />
                                <h3 class="text-[18px] font-semibold">Start something new</h3>
                                <p class="max-w-64 text-[14px] text-fg-3">Create a new project, then save it as a template to use it again</p>
                                <button type="button" class="btn mt-3" @click="go('blank')"><x-icon name="plus" :size="15" />Create blank project</button>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </template>

        {{-- Xem trước mẫu --}}
        <template x-if="step[0] === 't' && tpl">
            <div class="flex min-h-0 flex-1 flex-col">
                <header class="{{ $top }} border-b border-line">
                    <button type="button" class="btn btn-quiet btn-icon" @click="go('')" aria-label="Back to templates"><x-icon name="arrow-left" :size="18" /></button>
                    <p class="mr-auto text-[18px] font-semibold">Back to templates</p>
                    @include('projects.partials.create-close')
                </header>
                <div class="flex min-h-0 flex-1 max-lg:flex-col max-lg:overflow-y-auto">
                    <div class="w-[35%] shrink-0 border-r border-line bg-panel px-10 py-12 max-lg:w-full max-lg:border-r-0 xl:pl-32">
                        <div class="flex items-center gap-2 text-[13px] text-fg-2"><x-avatar :name="auth()->user()->name" :size="24" /><span>Created by <b>{{ auth()->user()->name }}</b></span>
                            <x-popover class="ml-auto" panel-class="w-48 p-1" align="right">
                                <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Template actions"><x-icon name="ellipsis" :size="18" /></button></x-slot:trigger>
                                <div role="menu" aria-label="Template actions"><button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] text-danger hover:bg-hover" @click="close(); ask = true"><x-icon name="trash-2" :size="15" />Delete template</button></div>
                            </x-popover>
                        </div>
                        <h1 class="mt-7 text-[28px] leading-9 break-words outline-none" tabindex="-1" x-text="tpl.name"></h1>
                        <p class="mt-4 inline-flex items-center gap-1.5 rounded bg-hover px-2 py-1 text-[13px] text-fg-2"><x-icon name="history" :size="14" /><span x-text="used(tpl)"></span></p>
                        <div x-show="ask" role="alert" class="mt-5 flex flex-wrap items-center gap-2 rounded-lg border border-line-strong p-3 text-[13px]">
                            <span class="mr-auto">Delete this template? Projects made from it stay.</span>
                            <button type="button" class="btn btn-quiet btn-sm" @click="ask = false">Keep</button>
                            <button type="button" class="btn btn-sm text-danger" @click="remove(tpl)">Delete</button>
                        </div>
                        <button type="button" class="btn btn-primary mt-8 h-11 w-full justify-center text-[15px]" @click="go('u' + tpl.id)">Use template</button>
                    </div>
                    <div class="min-w-0 flex-1 lg:overflow-y-auto">
                        <div class="px-10 pt-12 max-lg:px-6"><div class="mx-auto max-w-[720px] overflow-hidden rounded-t-xl border border-b-0 border-line bg-panel" aria-hidden="true">
                            <div class="flex items-center gap-3 border-b border-line px-4 py-3"><span class="grid size-8 place-items-center rounded-md bg-fg-2 text-bg"><x-icon name="list" :size="18" /></span><span class="min-w-0"><span class="block truncate text-[15px] font-semibold" x-text="tpl.name"></span><span class="block truncate text-[12px] text-fg-3" x-text="tpl.views.join('  ·  ')"></span></span></div>
                            <div class="h-80 overflow-hidden px-4 pb-4 [mask-image:linear-gradient(#000_80%,transparent)]">
                                <template x-for="p in tpl.preview" :key="p.name">
                                    <div class="pt-4"><p class="pb-1.5 text-[14px] font-semibold" x-text="p.name"></p>
                                        <template x-for="(r, i) in (p.rows.length ? p.rows : [null, null])" :key="i"><div class="flex h-8 items-center gap-2 border-t border-line text-[13px] last:border-b"><x-icon-js expr="r?.milestone ? 'diamond' : 'circle-check'" :size="15" class="text-fg-3" /><span x-show="r" class="min-w-0 truncate" x-text="r?.title"></span><span x-show="!r" class="h-2 w-40 rounded-full bg-hover"></span></div></template>
                                    </div>
                                </template>
                            </div>
                        </div></div>
                        <dl class="grid grid-cols-[8rem_minmax(0,1fr)] gap-x-6 gap-y-3 border-t border-line px-10 py-8 text-[14px] max-lg:px-6">
                            <dt class="text-fg-3">Sections</dt><dd x-text="tpl.sections.join(', ')"></dd>
                            <dt class="text-fg-3">Views</dt><dd x-text="tpl.views.join(', ')"></dd>
                            <dt class="text-fg-3">Fields</dt><dd x-text="[...tpl.fields, 'Story points'].join(', ')"></dd>
                            <dt class="text-fg-3">Tasks</dt><dd x-text="summary(tpl)"></dd>
                            <dt class="text-fg-3">Work days</dt><dd x-text="tpl.work_days === 'business' ? 'Business days (M-F)' : 'Every day'"></dd>
                        </dl>
                    </div>
                </div>
            </div>
        </template>

        {{-- New project: trống, hoặc từ mẫu --}}
        <template x-if="step === 'blank' || (step[0] === 'u' && tpl)">
            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
                <header class="{{ $top }}"><button type="button" class="btn btn-quiet btn-icon mr-auto" @click="go(tpl ? 't' + tpl.id : '')" aria-label="Back"><x-icon name="arrow-left" :size="18" /></button>@include('projects.partials.create-close')</header>
                <div class="mx-auto flex w-full max-w-[1328px] items-start gap-16 px-6 pb-16 max-lg:flex-col">
                    <form class="flex w-72 shrink-0 flex-col gap-6 max-lg:w-full" @submit.prevent="tpl ? create() : next()">
                        <h1 class="text-[32px] leading-10 outline-none" tabindex="-1">New project</h1>
                        <div x-show="tpl"><p class="{{ $label }}">Template</p><p class="mt-1.5 truncate text-[14px] font-semibold" x-text="tpl?.name"></p></div>
                        @include('projects.partials.create-name')
                        <div class="flex flex-col gap-1.5"><span class="{{ $label }}">Color</span>
                            <x-popover panel-class="p-3">
                                <x-slot:trigger><button type="button" class="btn w-full justify-start" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Color: ' + @js(\App\Models\Project::INKS)[color]"><span class="size-4 rounded" :class="'route-' + color" style="background: var(--ink)"></span><span x-text="@js(\App\Models\Project::INKS)[color]"></span><x-icon name="chevron-down" :size="15" class="ml-auto text-fg-3" /></button></x-slot:trigger>
                                <div role="menu" aria-label="Project color"><x-ink-grid value="color" pick="(c) => { color = c; close() }" /></div>
                            </x-popover>
                        </div>
                        <label x-show="!tpl" class="flex flex-col gap-1.5"><span class="{{ $label }}">Work days</span>
                            <select class="input h-9" x-model="workDays"><option value="all">Every day</option><option value="business">Business days (M-F)</option></select></label>
                        <div class="flex flex-col gap-1.5"><label for="np-emails" class="{{ $label }}">Share with (optional)</label>
                            <textarea id="np-emails" x-model="emails" rows="2" class="input h-auto resize-y py-2" placeholder="Add people by email, one or several" aria-describedby="np-share" @input="fail = ''"></textarea>
                            <select class="input h-9" x-show="list.length" x-model="role" aria-label="Role of the people you add"><template x-for="(l, k) in roles" :key="k"><option :value="k" x-text="l" :selected="role === k"></option></template></select>
                            <p id="np-share" class="text-[12px] text-fg-3">Only people you add can see this project.@if (config('app.registration')) People without an account get an email with a link.@else Only people with a Kairo account can be invited.@endif</p>
                        </div>
                        <div x-show="tpl?.tasks" class="flex flex-col gap-1.5">
                            <p class="{{ $label }}">Choose a start date for your project</p>
                            <x-date-field x-model="start" label="'Choose a start date for your project'" placeholder="No start date" class="w-full" />
                            <p id="np-range" class="text-[13px] text-fg-3" x-text="range || 'No start date: the tasks will have no due dates.'"></p>
                        </div>
                        <p x-show="fail" role="alert" class="flex items-start gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" class="mt-0.5 shrink-0" /><span x-text="fail"></span></p>
                        <button type="submit" class="btn btn-primary h-9 justify-center" :disabled="busy" x-text="tpl ? (busy ? 'Creating…' : 'Create project') : 'Continue'"></button>
                    </form>
                    @include('projects.partials.create-preview')
                </div>
            </div>
        </template>

        {{-- Choose views --}}
        <template x-if="step === 'views'">
            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
                <header class="{{ $top }}"><button type="button" class="btn btn-quiet btn-icon mr-auto" @click="go('blank')" aria-label="Back"><x-icon name="arrow-left" :size="18" /></button>@include('projects.partials.create-close')</header>
                <div class="mx-auto flex w-full max-w-[1520px] items-start gap-16 px-6 pb-16 max-xl:flex-col xl:px-10">
                    <form class="flex w-[652px] max-w-full shrink-0 flex-col gap-6" @submit.prevent="create()">
                        <h1 class="text-[20px] font-semibold outline-none" tabindex="-1">Choose views for your project</h1>
                        <template x-for="([title, keys], g) in groups" :key="title">
                            <fieldset x-show="g < 2 || more">
                                <legend class="mb-2 text-[13px] text-fg-3" x-text="title"></legend>
                                <div class="grid grid-cols-2 gap-3 max-sm:grid-cols-1">
                                    <template x-for="k in keys" :key="k">
                                        <label class="flex min-h-14 items-center gap-3 rounded-lg border px-4 py-2 text-[13px] transition-colors has-focus-visible:outline-2 has-focus-visible:outline-accent" :class="[views.includes(k) ? 'border-accent bg-accent-soft' : 'border-line hover:bg-hover', k !== 'list' && 'cursor-pointer']" @mouseenter="hover = k" @mouseleave="hover = null">
                                            <input type="checkbox" class="sr-only" :checked="views.includes(k)" :disabled="k === 'list'" @change="toggleView(k)" @focus="hover = k" @blur="hover = null">
                                            <span class="grid size-6 shrink-0 place-items-center"><span x-show="views.includes(k)" class="text-accent-text"><x-icon name="check" :size="18" /></span><span x-show="!views.includes(k)" class="text-fg-2"><x-icon-js expr="types[k].icon" :size="20" /></span></span>
                                            <span class="min-w-0"><span class="block text-[14px] font-semibold"><span x-text="types[k].label"></span><span x-show="k === 'list'" class="text-[13px] font-normal text-fg-2"> (required)</span></span><span class="block text-[12px] text-fg-2" x-text="types[k].hint + (k === 'timesheets' ? '. Turns on Time tracking' : '')"></span></span>
                                        </label>
                                    </template>
                                </div>
                            </fieldset>
                        </template>
                        <button type="button" x-show="!more" class="self-start text-[14px] text-accent-text hover:underline" @click="more = true">Show more views</button>
                        <label class="flex items-center gap-3 text-[13px]"><span class="{{ $label }}">Open the project on</span>
                            <select class="input h-9 w-44" x-model="first"><template x-for="k in picked" :key="k"><option :value="k" x-text="types[k].label" :selected="first === k"></option></template></select></label>
                        <p x-show="fail" role="alert" class="flex items-start gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" class="mt-0.5 shrink-0" /><span x-text="fail"></span></p>
                        <div class="grid grid-cols-2 gap-2"><button type="button" class="btn h-9 justify-center" @click="go('blank')">Back</button>
                            <button type="submit" class="btn btn-primary h-9 justify-center" :disabled="busy" x-text="busy ? 'Creating…' : 'Create project'"></button></div>
                    </form>
                    @include('projects.partials.create-preview')
                </div>
            </div>
        </template>

        {{-- Import CSV (BR13.15): tạo dự án rồi mở hộp Import ở dự án đó --}}
        <template x-if="step === 'import'">
            <div class="flex min-h-0 flex-1 flex-col overflow-y-auto">
                <header class="{{ $top }}"><button type="button" class="btn btn-quiet btn-icon mr-auto" @click="go('')" aria-label="Back"><x-icon name="arrow-left" :size="18" /></button>@include('projects.partials.create-close')</header>
                <form class="mx-auto mt-8 flex w-[420px] max-w-full flex-col gap-6 px-6 sm:px-0" @submit.prevent="create()">
                    <h1 class="text-[24px] font-semibold outline-none" tabindex="-1">First, tell us about your project</h1>
                    @include('projects.partials.create-name')
                    <p x-show="fail" role="alert" class="flex items-start gap-1.5 text-[13px] text-danger"><x-icon name="circle-alert" :size="15" class="mt-0.5 shrink-0" /><span x-text="fail"></span></p>
                    <button type="submit" class="btn btn-primary h-9 justify-center" :disabled="busy" x-text="busy ? 'Creating…' : 'Select file to import'"></button>
                    <p class="text-[13px] text-fg-3">Next, choose a CSV file and match its columns. Undo import also removes the new project.</p>
                </form>
            </div>
        </template>
    </div>
</x-app-shell>
