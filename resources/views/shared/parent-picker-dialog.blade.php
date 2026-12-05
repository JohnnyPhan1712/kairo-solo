{{-- 2026-12-05: hộp chọn việc cha khi Convert to › Subtask từ thanh chọn nhiều hoặc menu chuột phải (lúc detail panel đang đóng).
     Dùng chung Alpine.data('parentPicker') với thanh trong detail-panel. --}}
<div x-data="parentPicker"
     x-on:parent-picker.window="(Array.isArray($event.detail) || panel !== $event.detail?.id) && open($event.detail)"
     x-show="t" x-cloak x-transition.opacity.duration.150ms
     class="fixed inset-0 z-50 bg-black/55" @click.self="close()" @keydown.escape.window.stop="t && close()">
    <template x-if="t">
        <section role="dialog" aria-modal="true" aria-labelledby="pp-dlg-title" class="panel-slide mx-auto mt-[14vh] w-[460px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
            <header class="flex h-12 items-center gap-2 border-b border-line px-5">
                <h2 id="pp-dlg-title" class="text-[14px] font-semibold" x-text="ask ? (multi ? 'Move these tasks to another project?' : 'Move this task to another project?') : (multi ? 'Make ' + items.length + ' tasks subtasks of another task' : 'Make “' + t.title + '” a subtask of another task')"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="close()" aria-label="Cancel converting to a subtask"><x-icon name="x" :size="15" /></button>
            </header>
            <div class="px-5 py-4">
                <div x-show="!ask" class="relative">
                    <input x-ref="q" x-model="q" @input.debounce.250ms="search()" @keydown.down.prevent="hi = Math.min(hi + 1, list.length - 1)" @keydown.up.prevent="hi = Math.max(hi - 1, 0)" @keydown.enter.prevent="list[hi] && pick(list[hi])"
                           class="input" placeholder="Find a task" aria-label="Find the parent task" autocomplete="off" role="combobox" aria-controls="parent-dlg-list" :aria-expanded="list.length > 0">
                    <ul id="parent-dlg-list" role="listbox" aria-label="Tasks" class="mt-2 max-h-64 overflow-y-auto rounded-lg border border-line bg-raised p-1">
                        <template x-for="(x, i) in list" :key="x.id">
                            <li><button type="button" role="option" :aria-selected="i === hi" class="flex h-9 w-full items-center gap-2.5 rounded-md px-2 text-left text-[13px] hover:bg-hover" :class="i === hi && 'bg-hover'" @mouseenter="hi = i" @click="pick(x)">
                                <x-icon-js expr="x.milestone ? 'diamond' : 'circle-check'" :size="15" class="text-fg-3" /><span class="min-w-0 flex-1 truncate" x-text="x.title"></span>
                                <span class="shrink-0 text-[12px] text-fg-3" x-text="x.place"></span>
                            </button></li>
                        </template>
                        <li x-show="!list.length" class="px-2 py-1.5 text-[13px] text-fg-3" x-text="q.trim().length < 2 ? 'Type at least 2 letters to search all your tasks.' : 'No task matches. A subtask cannot be a parent.'"></li>
                    </ul>
                </div>
                <template x-if="ask">
                    <div class="flex flex-col gap-3">
                        <p class="text-[13px] text-fg-2">
                            <span x-text="multi ? 'Selected tasks will move to ' : 'It goes to '"></span>
                            <span class="font-semibold text-fg" x-text="ask.place === 'My tasks' ? 'Only me' : ask.place"></span>
                            with <span class="font-semibold text-fg" x-text="'“' + ask.title + '”'"></span>.
                            <span x-show="items.some((i) => i.project && i.project !== String(ask.project ?? ''))">Fields and dependencies from the old project will be removed.</span>
                        </p>
                        <div class="flex justify-end gap-2">
                            <x-btn size="sm" @click="ask = null; $nextTick(() => $refs.q?.focus())">Back</x-btn>
                            <x-btn size="sm" variant="primary" @click="pick(ask)">Move and convert</x-btn>
                        </div>
                    </div>
                </template>
            </div>
        </section>
    </template>
</div>
