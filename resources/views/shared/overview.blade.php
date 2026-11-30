{{-- OVERVIEW (BR110, 2026-11-30, như Asana): trái là Project description, Project roles; phải là Activity (cập nhật trạng thái,
     thành viên vào, ngày tạo). Chỉ ở dự án. Nằm trong taskView; dữ liệu $store.overview (modules/projects.js). --}}
<template x-if="type === 'overview' && $store.overview">
    <div class="min-h-0 flex-1 overflow-auto">
        <div class="mx-auto grid max-w-[1120px] grid-cols-[minmax(0,1fr)_340px] gap-10 px-6 pt-6 pb-24 max-lg:grid-cols-1">
            <div class="flex min-w-0 flex-col gap-8">
                <section aria-labelledby="ov-desc">
                    <h2 id="ov-desc" class="mb-2 text-[16px] font-semibold">Project description</h2>
                    <template x-if="st.canEdit(code)">
                        <div class="relative rounded-lg border border-transparent transition-colors hover:border-line-strong focus-within:border-accent"
                             x-data="editor($store.overview, { field: 'description', html: true, lazy: true, label: 'Project description', code, owner: () => st.project(code), placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : 'What\'s this project about?' })"
                             @focusin="focused = true" @focusout="leave($event); $nextTick(() => focused || $store.overview.saveDescription(code))">
                            <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
                            <div data-editor-mount x-ignore class="rte -mx-px min-h-20 cursor-text px-2 py-1.5 text-[14px]"></div>
                        </div>
                    </template>
                    <template x-if="!st.canEdit(code)">
                        <div>
                            <div class="rte cmt break-words text-[14px]" x-html="$store.overview.description" x-effect="$nextTick(() => window.kairoTex($el, $store.overview.description))"></div>
                            <p x-show="!$store.overview.description" class="text-[13px] text-fg-3">No description yet.</p>
                        </div>
                    </template>
                </section>

                <section aria-labelledby="ov-roles">
                    <h2 id="ov-roles" class="mb-3 text-[16px] font-semibold">Project roles</h2>
                    <ul class="grid grid-cols-2 gap-x-6 gap-y-4 max-sm:grid-cols-1">
                        @if (($role ?? null) === "owner")
                            <li><button type="button" class="flex w-full items-center gap-3 rounded-lg text-left text-[13px] text-fg-2 hover:text-fg" @click="$dispatch('open-share')"><span class="grid size-9 shrink-0 place-items-center rounded-full border border-dashed border-line-strong"><x-icon name="plus" :size="16" /></span>Add member</button></li>
                        @endif
                        <template x-for="m in $store.overview.members" :key="m.id">
                            <li class="flex min-w-0 items-center gap-3 text-[13px]"><x-avatar-js expr="m.name" :size="36" /><span class="min-w-0"><span class="block truncate font-semibold" x-text="m.name"></span><span class="block text-[12px] text-fg-3" x-text="$store.overview.roles[m.role]"></span></span></li>
                        </template>
                    </ul>
                </section>
            </div>

            <aside class="min-w-0" aria-labelledby="ov-act">
                <div class="mb-3 flex items-center gap-2">
                    <h2 id="ov-act" class="mr-auto text-[16px] font-semibold">Activity</h2>
                    <button type="button" x-show="st.canEdit(code)" class="btn btn-quiet btn-sm" @click="$store.overview.write($store.overview.status)">Update status</button>
                </div>
                <ul class="flex flex-col gap-4">
                    <template x-for="a in $store.overview.activity" :key="a.key">
                        <li>
                            <template x-if="a.u">
                                <button type="button" class="flex w-full flex-col items-start gap-1.5 rounded-lg border border-line bg-panel px-3 py-2.5 text-left hover:border-line-strong" @click="$store.overview.show(a.u.id)">
                                    <span class="proj-status inline-flex h-6 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold" :data-status="a.u.status"><span class="size-2 rounded-full bg-current"></span><span x-text="$store.overview.labels[a.u.status]"></span></span>
                                    <span class="w-full truncate text-[13px] font-semibold" x-text="a.u.title"></span>
                                    <span class="flex items-center gap-1.5 text-[12px] text-fg-3"><x-avatar-js expr="a.u.by" :size="18" /><span x-text="a.u.by + ' · ' + st.fmtWhen(new Date(a.at))"></span></span>
                                </button>
                            </template>
                            <template x-if="!a.u">
                                <div class="flex items-start gap-2.5 px-3 text-[13px]"><x-icon-js expr="a.icon" :size="15" class="mt-0.5 shrink-0 text-fg-3" /><span class="min-w-0"><span class="block font-medium" x-text="a.text"></span><span class="block text-[12px] text-fg-3" x-text="(a.by ? a.by + ' · ' : '') + st.fmtWhen(new Date(a.at))"></span></span></div>
                            </template>
                        </li>
                    </template>
                </ul>
            </aside>
        </div>
    </div>
</template>
