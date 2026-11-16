@props(['comments' => 'false', 'newest' => 'true'])
{{-- History tab of a task (UC38, FR40): its audit_logs, newest first, as GET /tasks/{task}/history returns them. A row reads
     "who did what · when" over "old → new"; a description folds its previous version away. Restore this value sets the old
     value back and adds a row (BR40): it asks first when the field changed again later, and says why when the value is no
     longer valid. The owner and editors restore; a viewer only reads. Loads when first shown (the mockup fakes it; the
     mockup store can make it slow or fail). Must sit inside a task (t) and the tabs' x-data (tab). $comments (Alpine): mix the
     task's comments in, as Asana's All activity; $newest (Alpine): newest first. --}}
@php
    $note = 'mt-2 flex items-start gap-2 rounded-md border p-3 text-[13px]';
@endphp
<div x-data="{ state: 'idle', open: null, ask: null, why: null, timer: null,
        load() {
            this.state = 'loading'; this.open = this.ask = this.why = null; clearTimeout(this.timer);
            if (window.taskSync) return window.taskSync.history(t).then(() => this.state = 'ready', () => this.state = 'error');
            const mode = (this.$store.mockup || {}).load || 'ok';
            if (mode !== 'slow') this.timer = setTimeout(() => this.state = mode === 'fail' ? 'error' : 'ready', 450);
        },
        tryRestore(r) {
            this.ask = this.why = null;
            if (this.$store.tasks.histInvalid(t, r)) return this.why = r.id;
            if (this.$store.tasks.histLater(t, r)) return this.ask = r.id;
            this.restore(r);
        },
        async restore(r) {
            const s = this.$store.tasks;
            this.ask = null;
            try { await s.restore(t, r) } catch (e) { return this.$dispatch('app-toast', { kind: 'error', text: e.message }) }
            this.$dispatch('app-toast', r.key === 'description' ? 'Description restored to the earlier version' : s.histLabel(r.key) + ' restored to ' + s.histValue(r.key, r.old));
            this.$nextTick(() => [...this.$root.querySelectorAll('li')].at({{ $newest }} ? 0 : -1)?.scrollIntoView({ block: 'nearest' }));
        } }"
     x-effect="panel === t.id && tab === 'history' && state === 'idle' && load()" @mockup-reload.window="state = 'idle'">

    <div x-show="state === 'loading' || state === 'idle'" class="flex flex-col gap-4" aria-busy="true" aria-label="Loading history">
        @foreach ([62, 48, 70, 40] as $w)
            <div class="flex gap-2.5"><div class="skeleton size-[26px] rounded-full"></div><div class="flex flex-1 flex-col gap-2 pt-1"><div class="skeleton h-3" style="width: {{ $w }}%"></div><div class="skeleton h-3 w-1/3"></div></div></div>
        @endforeach
    </div>

    <div x-show="state === 'error'" x-cloak role="alert" class="flex items-start gap-3 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3.5">
        <x-icon name="triangle-alert" :size="16" class="mt-0.5 text-warn" />
        <div class="text-[13px]"><p class="font-semibold">The history could not be loaded</p><p class="mt-0.5 text-fg-2">Check your connection. The task itself is up to date.</p>
            <x-btn size="sm" icon="refresh-cw" class="mt-2.5" @click="load()">Try again</x-btn></div>
    </div>

    <div x-show="state === 'ready'" x-cloak x-transition:enter="transition-opacity duration-150" x-transition:enter-start="opacity-0">
        <p x-show="!$store.tasks.canRestore(t)" class="mb-3 flex items-center gap-1.5 text-[12px] text-fg-3"><x-icon name="eye" :size="13" /><span x-text="t.deleted ? 'This task is in Trash. Restore it to change any value.' : 'You can see every change. Only the owner and editors can restore a value.'"></span></p>
        <ol class="flex flex-col" :aria-label="{{ $newest }} ? 'Activity, newest first' : 'Activity, oldest first'">
            <template x-for="(r, i) in $store.tasks.activity(t, {{ $comments }}, {{ $newest }})" :key="r.id">
                <li class="group/h relative flex gap-2.5 pb-4" :class="r.fresh && 'hist-new'">
                    {{-- the thread down the avatars --}}
                    <span x-show="i < $store.tasks.activity(t, {{ $comments }}, false).length - 1" class="absolute top-8 bottom-1 left-[12.5px] w-px bg-line" aria-hidden="true"></span>
                    <template x-if="r.comment">
                        <div class="relative min-w-0 flex-1" x-data="{ get c() { return r.comment } }"><x-comment-item list="t.comments" code="t.project" owner="t" /></div>
                    </template>
                    <template x-if="!r.comment"><div class="contents">
                    <x-avatar-js expr="r.by || 'Kairo'" :size="26" class="relative" />
                    <div class="min-w-0 flex-1">
                        <p class="flex min-h-[26px] items-baseline gap-1.5 pt-[3px] text-[13px]">
                            <span class="min-w-0"><span class="font-semibold" x-text="r.by || 'Kairo'"></span>
                                <span class="text-fg-2" x-text="{ created: 'created this task', deleted: 'deleted this task', completed: 'marked it complete', reopened: 'marked it incomplete', restored: 'restored ' + $store.tasks.histLabel(r.key), updated: 'changed ' + $store.tasks.histLabel(r.key) }[r.action]"></span></span>
                            <time class="ml-auto shrink-0 text-[12px] text-fg-3 num" :datetime="r.at" x-text="$store.tasks.fmtWhen(new Date(r.at))"></time>
                        </p>

                        <template x-if="r.key">
                            <div class="mt-1 flex flex-wrap items-center gap-x-1.5 gap-y-1 text-[13px]">
                                <template x-if="r.key !== 'description'">
                                    <span class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span class="text-fg-3" x-text="$store.tasks.histValue(r.key, r.old)"></span>
                                        <x-icon name="arrow-right" :size="13" class="text-fg-3" />
                                        <span class="text-fg" x-text="$store.tasks.histValue(r.key, r.new)"></span>
                                    </span>
                                </template>
                                <template x-if="r.key === 'description'">
                                    <button type="button" class="-ml-1 rounded px-1 text-accent-text hover:underline" @click="open = open === r.id ? null : r.id" :aria-expanded="open === r.id"
                                            x-text="open === r.id ? 'Hide previous version' : 'View previous version'"></button>
                                </template>
                                <button type="button" x-show="$store.tasks.canRestore(t) && ask !== r.id" class="btn btn-quiet btn-sm ml-auto text-fg-2 opacity-0 group-hover/h:opacity-100 group-focus-within/h:opacity-100 [@media(hover:none)]:opacity-100"
                                        @click="tryRestore(r)" :aria-label="'Restore ' + $store.tasks.histLabel(r.key) + (r.key === 'description' ? ' to the previous version' : ' to ' + $store.tasks.histValue(r.key, r.old))">
                                    <x-icon name="rotate-ccw" :size="13" />Restore this value
                                </button>
                            </div>
                        </template>

                        {{-- the description as it was before this change --}}
                        <div x-show="open === r.id" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1"
                             class="mt-2 max-h-56 overflow-y-auto whitespace-pre-wrap break-words rounded-md border border-line bg-bg px-3 py-2 text-[13px] text-fg-2" x-text="r.old || 'Empty'"></div>

                        {{-- UC38 3a: the field changed again later, so restoring overwrites that --}}
                        <div x-show="ask === r.id" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" role="group" :aria-label="'Confirm restoring ' + $store.tasks.histLabel(r.key)"
                             class="{{ $note }} border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))]" @keydown.escape.stop="ask = null">
                            <x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" />
                            <div class="min-w-0">
                                <template x-if="ask === r.id">
                                    <p class="text-fg-2"><span x-text="$store.tasks.histLabel(r.key)"></span> was changed again after this (<span class="font-semibold text-fg" x-text="$store.tasks.histLater(t, r).by || 'Kairo'"></span>,
                                        <span class="num" x-text="$store.tasks.fmtWhen(new Date($store.tasks.histLater(t, r).at))"></span>). Restoring replaces what it is now<template x-if="r.key !== 'description'"><span>, <span class="font-semibold text-fg" x-text="$store.tasks.histValue(r.key, $store.tasks.histNow(t, r.key))"></span></span></template>.</p>
                                </template>
                                <div class="mt-2.5 flex gap-2"><x-btn variant="primary" size="sm" @click="restore(r)">Restore anyway</x-btn><x-btn size="sm" @click="ask = null">Cancel</x-btn></div>
                            </div>
                        </div>

                        {{-- UC38 4a: the old value is not valid any more --}}
                        <div x-show="why === r.id" x-cloak x-transition:enter="transition duration-150" x-transition:enter-start="opacity-0 -translate-y-1" role="alert"
                             class="{{ $note }} border-line-strong bg-raised">
                            <x-icon name="circle-minus" :size="15" class="mt-0.5 text-fg-3" />
                            <p class="min-w-0 flex-1 text-fg-2"><span class="font-semibold text-fg">This value can't be restored.</span> <span x-text="why === r.id ? $store.tasks.histInvalid(t, r) : ''"></span></p>
                            <button type="button" class="btn btn-quiet btn-icon btn-sm -my-1 shrink-0" @click="why = null" aria-label="Dismiss"><x-icon name="x" :size="14" /></button>
                        </div>
                    </div>
                    </div></template>
                </li>
            </template>
        </ol>
        <p x-show="!$store.tasks.histOf(t).some((r) => r.key)" class="mb-3 text-[13px] text-fg-3">No changes since this task was created. Edits to its title, dates, assignee, fields and description show up here.</p>
        <p class="text-[12px] text-fg-3">Nothing here is ever deleted. Restoring a value adds a new row.</p>
    </div>
</div>
