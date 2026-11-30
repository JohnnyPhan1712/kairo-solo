{{-- BR04.08: các mục nổi bật của bài cập nhật trạng thái ($list: biểu thức Alpine, dạng StatusHighlightService::block). $edit: ở trang
     soạn, có tính lại và bỏ mục (statusDraft). $project: biểu thức id dự án để mở việc. --}}
@php $edit ??= false; @endphp
<template x-for="b in {{ $list }}" :key="b.key">
    <section class="group/hl mt-8" :aria-label="$store.statusHl.title(b)">
        <div class="flex items-center gap-2">
            <template x-if="b.items"><span class="shrink-0" :class="b.state === 'completed' ? 'text-ok' : b.state === 'overdue' ? 'text-danger' : 'text-fg-3'"><x-icon-js expr="b.kind === 'milestones' ? 'diamond' : 'circle-check'" :size="16" x-bind:class="b.kind === 'milestones' && b.state === 'completed' && 'fill-current'" /></span></template>
            <h4 class="text-[15px] font-semibold" x-text="$store.statusHl.title(b)"></h4>
            <span class="text-[12px] text-fg-3" x-text="'as of ' + $store.statusHl.ago(b.at)"></span>
            @if ($edit)
                <span class="ml-auto flex gap-0.5 opacity-0 group-hover/hl:opacity-100 group-focus-within/hl:opacity-100">
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="refresh(b)" aria-label="Refresh" title="Refresh the numbers"><x-icon name="refresh-cw" :size="15" /></button>
                    <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="drop(b)" aria-label="Remove from update" title="Remove from update"><x-icon name="x" :size="15" /></button>
                </span>
            @endif
        </div>
        <template x-if="b.items">
            <ul class="mt-3 flex flex-col gap-1.5">
                <template x-for="t in b.items" :key="t.id">
                    <li><a class="block truncate rounded-md border border-line px-3 py-2 text-[13px] hover:border-line-strong" :href="`/projects/${ {{ $project }} }?task=${t.id}`" x-text="t.title"></a></li>
                </template>
                <li x-show="b.more > 0" class="px-1 text-[12px] text-fg-3" x-text="`and ${b.more} more`"></li>
                <li x-show="!b.items.length" class="px-1 text-[13px] text-fg-3">Nothing to show</li>
            </ul>
        </template>
        <template x-if="b.rows">
            <div class="mt-7">
                <p x-show="!b.rows.length" class="px-1 text-[13px] text-fg-3">Nothing to show</p>
                {{-- Biểu đồ que như Asana: vạch ngang ở mức, que, chấm tròn kèm số --}}
                <div x-show="b.rows.length" class="flex gap-2">
                    <div class="flex h-40 w-6 flex-col justify-between text-right text-[11px] text-fg-3" aria-hidden="true"><template x-for="n in $store.statusHl.ticks(b)" :key="n"><span class="-my-2 leading-4" x-text="n"></span></template></div>
                    <ul class="relative flex min-w-0 flex-1 justify-around">
                        <li class="pointer-events-none absolute inset-x-0 top-0 flex h-40 flex-col justify-between" aria-hidden="true"><template x-for="n in $store.statusHl.ticks(b)" :key="n"><span class="border-t border-line"></span></template></li>
                        <template x-for="(r, i) in b.rows" :key="i">
                            <li class="relative flex min-w-0 max-w-24 flex-1 flex-col items-center" :title="`${r.label}: ${r.n}`">
                                <span class="flex h-40 w-full flex-col items-center justify-end">
                                    <span class="relative w-1.5 bg-[color-mix(in_oklch,var(--accent)_60%,transparent)]" :style="`height: ${(r.n / $store.statusHl.top(b)) * 100}%`">
                                        <span class="absolute -top-1.5 -left-[3px] size-3 rounded-full bg-accent"></span>
                                        <span class="absolute -top-6 left-1/2 -translate-x-1/2 text-[11px] font-semibold" x-text="r.n"></span>
                                    </span>
                                </span>
                                <span class="mt-2 w-full truncate px-0.5 text-center text-[11px] text-fg-2" x-text="r.label"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </template>
    </section>
</template>
