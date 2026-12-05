@include('shared.page-conflict')
{{-- Đợt 23, hộp thoại của menu Page như Asana (pageDlg trong taskView): Attach page (tìm việc để gắn, danh sách việc đã
     gắn có Detach) và Duplicate page (tên, chép nội dung hay không). --}}
<template x-if="pageDlg">
    <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-start bg-black/55 pt-[14vh]" @click.self="pageDlg = null" @keydown.escape.window="pageDlg = null">
        <section role="dialog" aria-modal="true" :aria-label="pageDlg.kind === 'dup' ? 'Duplicate page' : 'Attach page'" class="panel-slide mx-auto w-[520px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
            <header class="flex h-14 items-center border-b border-line px-5">
                <h2 class="text-[15px] font-semibold" x-text="pageDlg.kind === 'dup' ? 'Duplicate page' : 'Attach page'"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="pageDlg = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </header>

            <template x-if="pageDlg.kind === 'attach'">
                <div class="flex flex-col gap-4 p-5">
                    <div class="relative">
                        <input data-attach-q x-model="pageDlg.q" class="input" placeholder="Start typing the name of a task" aria-label="Find a task to attach this page to" autocomplete="off">
                        <ul x-show="pageDlg.q.trim()" class="mt-1 max-h-56 overflow-y-auto rounded-md border border-line-strong bg-raised p-1" role="listbox" aria-label="Tasks">
                            <template x-for="t in attachCandidates(pageDlg.p, pageDlg.q)" :key="t.id">
                                <li><button type="button" role="option" class="flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover" @click="$store.tasks.attachPage(t, pageDlg.p); pageDlg.q = ''">
                                    <x-icon name="circle-check" :size="15" class="text-fg-3" /><span class="truncate" x-text="t.title"></span>
                                    <span class="ml-auto shrink-0 text-[12px] text-fg-3" x-text="t.project ? $store.tasks.pname(t.project) : 'My tasks'"></span>
                                </button></li>
                            </template>
                            <li x-show="!attachCandidates(pageDlg.p, pageDlg.q).length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="pageDlg.p.scope === 'my' ? 'No task matches.' : 'No task of this project matches.'"></li>
                        </ul>
                    </div>
                    <div>
                        <h3 class="mb-1.5 text-[13px] font-semibold text-fg-2">Attached to</h3>
                        <ul>
                            <template x-for="x in attachedTo(pageDlg.p)" :key="x.a.id">
                                <li class="group/at flex h-9 items-center gap-2 border-b border-line text-[13px]">
                                    <x-icon name="circle-check" :size="15" class="text-fg-3" /><span class="min-w-0 truncate" x-text="x.t.title"></span>
                                    <button type="button" class="btn btn-quiet btn-sm ml-auto shrink-0" @click="detachPage(x)" :aria-label="'Detach from ' + x.t.title">Detach</button>
                                </li>
                            </template>
                        </ul>
                        <p x-show="!attachedTo(pageDlg.p).length" class="text-[13px] text-fg-3">Not attached to any task yet. Anyone who can see a task it is attached to can read it.</p>
                    </div>
                    <div class="flex justify-end"><x-btn @click="pageDlg = null">Done</x-btn></div>
                </div>
            </template>

            <template x-if="pageDlg.kind === 'dup'">
                <form class="flex flex-col gap-4 p-5" @submit.prevent="duplicatePage()">
                    <label class="flex flex-col gap-1.5 text-[12px] font-semibold text-fg-2">Page name
                        <input data-dup-title x-model="pageDlg.title" class="input font-normal" maxlength="255" autocomplete="off">
                    </label>
                    <fieldset>
                        <legend class="mb-1.5 text-[12px] font-semibold text-fg-2">What will be duplicated</legend>
                        <label class="flex h-10 items-center gap-2.5 rounded-md border border-line-strong px-3 text-[13px]"><input type="checkbox" class="check" x-model="pageDlg.content">Page content</label>
                    </fieldset>
                    <div class="flex justify-end gap-2"><x-btn @click="pageDlg = null">Cancel</x-btn><x-btn variant="primary" type="submit">Duplicate</x-btn></div>
                </form>
            </template>
        </section>
    </div>
</template>
