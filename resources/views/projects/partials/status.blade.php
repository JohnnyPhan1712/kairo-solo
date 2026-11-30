{{-- BR110 (2026-11-30): hộp soạn và hộp đọc cập nhật trạng thái như Asana (màu Kairo). Dữ liệu, lệnh: $store.overview
     (modules/projects.js). Nằm trong projectHead, trong taskView (st, code). Cần $statuses, $editable từ head. --}}
@php $chip = 'proj-status inline-flex h-6 shrink-0 items-center gap-1.5 rounded px-1.5 text-[12px] font-semibold'; @endphp
@if ($editable)
    <template x-if="$store.overview.form">
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" x-data="{ discard: false, close() { $store.overview.dirty ? (this.discard = true) : $store.overview.closeForm() } }" @keydown.escape="close()">
            <form role="dialog" aria-modal="true" aria-label="Status update" @submit.prevent="$store.overview.save(name)" @keydown.tab="st.trapTab($event, $el)"
                  class="panel-slide flex max-h-[calc(100dvh-32px)] w-[760px] max-w-full flex-col rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <header class="flex flex-wrap items-center gap-2 border-b border-line px-5 py-3 text-[13px]">
                    <span class="dot-route"></span><span class="truncate text-fg-2" x-text="name"></span><x-icon name="chevron-right" :size="14" class="text-fg-3" /><span class="font-semibold">Status update</span>
                    <span class="ml-auto text-[12px] text-fg-3" x-show="!$store.overview.form.id" x-text="((n) => n + (n === 1 ? ' person' : ' people') + ' will be notified')($store.overview.members.length - 1)"></span>
                    <button type="submit" class="btn btn-primary btn-sm" :disabled="$store.overview.busy" x-text="$store.overview.form.id ? 'Save changes' : 'Post'"></button>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="close()" aria-label="Close" title="Close"><x-icon name="x" :size="16" /></button>
                </header>
                <div class="min-h-0 flex-1 overflow-y-auto px-8 py-6 max-md:px-5">
                    <input class="w-full bg-transparent text-[22px] font-semibold tracking-tight placeholder:text-fg-3 focus:outline-none" x-model="$store.overview.form.title" x-init="$nextTick(() => $el.focus())" maxlength="255"
                           :required="!!$store.overview.form.id" :placeholder="$store.overview.defaultTitle(name)" aria-label="Title">
                    <dl class="mt-4 grid grid-cols-[96px_1fr] items-center gap-y-2 text-[13px]">
                        <dt class="text-fg-3">Status</dt>
                        <dd>
                            <x-popover panel-class="w-48 p-1.5">
                                <x-slot:trigger>
                                    <button type="button" class="{{ $chip }}" :data-status="$store.overview.form.status" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Status">
                                        <span class="size-2 rounded-full bg-current"></span><span x-text="$store.overview.labels[$store.overview.form.status]"></span><x-icon name="chevron-down" :size="13" /></button>
                                </x-slot:trigger>
                                <ul role="menu" aria-label="Status" class="flex flex-col gap-0.5">
                                    @foreach ($statuses as $k => $label)
                                        <li><button type="button" role="menuitemradio" :aria-checked="$store.overview.form.status === '{{ $k }}'" class="flex w-full rounded-md px-1.5 py-1 hover:bg-hover" @click="$store.overview.form.status = '{{ $k }}'; close()"><span class="{{ $chip }}" data-status="{{ $k }}"><span class="size-2 rounded-full bg-current"></span>{{ $label }}</span></button></li>
                                    @endforeach
                                </ul>
                            </x-popover>
                        </dd>
                        <dt class="text-fg-3">Owner</dt>
                        <dd class="flex items-center gap-2" x-data="{ get who() { return ($store.overview.members.find((m) => m.role === 'owner') || {}).name || '' } }"><x-avatar-js expr="who" :size="22" /><span x-text="who"></span></dd>
                        <dt class="text-fg-3" x-show="due">Due date</dt>
                        <dd x-show="due" x-text="due && new Date(due + 'T00:00').toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })"></dd>
                    </dl>
                    <div class="relative mt-5 rounded-lg border border-line transition-colors focus-within:border-accent"
                         x-data="editor($store.overview.form, { field: 'body', html: true, label: 'Status update', code, owner: () => st.project(code), submit: () => $store.overview.save(name),
                                 placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : 'How is this project going?' })"
                         @focusin="focused = true" @focusout="leave($event)">
                        <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
                        <div data-editor-mount x-ignore class="rte min-h-56 cursor-text px-3 py-2 text-[14px]"></div>
                    </div>
                </div>
                <footer x-show="discard" x-cloak class="flex flex-wrap items-center justify-end gap-2 border-t border-line px-5 py-3 text-[13px]" role="alert">
                    <span class="mr-auto">Discard what you wrote?</span>
                    <x-btn size="sm" @click="discard = false">Keep editing</x-btn><x-btn variant="danger" size="sm" @click="$store.overview.closeForm()">Discard</x-btn>
                </footer>
            </form>
        </div>
    </template>
@endif

<template x-if="$store.overview.open && $store.overview.current">
    <div class="fixed inset-0 z-40 grid place-items-center bg-black/55 p-4" @click.self="$store.overview.close()" @keydown.escape="$store.overview.close()">
        <section role="dialog" aria-modal="true" :aria-label="'Status of ' + name" tabindex="-1" x-init="$nextTick(() => $el.focus())" @keydown.tab="st.trapTab($event, $el)" x-data="{ ask: false, get u() { return $store.overview.current || {} } }"
                 class="panel-slide flex h-[min(720px,calc(100dvh-32px))] w-[960px] max-w-full flex-col overflow-hidden rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)] focus:outline-none">
            <header class="flex items-center gap-2 border-b border-line px-5 py-3">
                <h2 class="mr-auto truncate text-[15px] font-semibold" x-text="'Status of ' + name"></h2>
                @if ($editable)<button type="button" class="btn btn-primary btn-sm" @click="$store.overview.write($store.overview.status)">Update status</button>@endif
                <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$store.overview.close()" aria-label="Close" title="Close"><x-icon name="x" :size="16" /></button>
            </header>
            <div class="flex min-h-0 flex-1 max-md:flex-col">
                <ul class="w-72 shrink-0 overflow-y-auto border-r border-line p-2 max-md:max-h-40 max-md:w-full max-md:border-b max-md:border-r-0" aria-label="Status updates">
                    <template x-for="x in $store.overview.updates" :key="x.id">
                        <li><button type="button" class="flex w-full flex-col items-start gap-1 rounded-md px-3 py-2 text-left hover:bg-hover" :class="x.id === u.id && 'bg-hover'" :aria-current="x.id === u.id" @click="$store.overview.open = x.id; ask = false">
                            <span class="w-full truncate text-[13px] font-semibold" x-text="x.title"></span>
                            <span class="flex items-center gap-2 text-[12px] text-fg-3"><span class="{{ $chip }}" :data-status="x.status"><span class="size-2 rounded-full bg-current"></span><span x-text="$store.overview.labels[x.status]"></span></span><span x-text="st.fmtWhen(new Date(x.at))"></span></span>
                        </button></li>
                    </template>
                </ul>
                <article class="min-w-0 flex-1 overflow-y-auto px-8 py-6 max-md:px-5">
                    <div class="flex items-start gap-2">
                        <h3 class="min-w-0 flex-1 break-words text-[20px] font-semibold tracking-tight" x-text="u.title"></h3>
                        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="$store.overview.copyLink(id, u.id)" aria-label="Copy status update link" title="Copy status update link"><x-icon name="link" :size="15" /></button>
                        <template x-if="u.can">
                            <x-popover panel-class="w-44 p-1">
                                <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions" title="More actions"><x-icon name="ellipsis" :size="16" /></button></x-slot:trigger>
                                <div role="menu" aria-label="Status update actions">
                                    <button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-[13px] hover:bg-hover" @click="close(); $store.overview.edit(u)"><x-icon name="pencil" :size="15" class="text-fg-3" />Edit status update</button>
                                    <button type="button" role="menuitem" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-[13px] text-danger hover:bg-hover" @click="close(); $store.overview.remove(u)"><x-icon name="trash-2" :size="15" />Delete</button>
                                </div>
                            </x-popover>
                        </template>
                    </div>
                    <p class="mt-1 flex items-center gap-1.5 text-[12px] text-fg-3"><x-avatar-js expr="u.by || ''" :size="20" /><span x-text="u.by + ' · ' + st.fmtWhen(new Date(u.at)) + (u.edited ? ' · edited' : '')"></span></p>
                    <dl class="mt-4 grid grid-cols-[96px_1fr] items-center gap-y-2 text-[13px]">
                        <dt class="text-fg-3">Status</dt><dd><span class="{{ $chip }}" :data-status="u.status"><span class="size-2 rounded-full bg-current"></span><span x-text="$store.overview.labels[u.status]"></span></span></dd>
                        <dt class="text-fg-3">Project</dt><dd class="flex items-center gap-1.5"><span class="dot-route"></span><span x-text="name"></span></dd>
                    </dl>
                    <div class="rte cmt mt-5 break-words text-[14px]" x-html="u.body" x-effect="u.body; $nextTick(() => window.kairoTex($el, u.body))"></div>
                </article>
            </div>
        </section>
    </div>
</template>
