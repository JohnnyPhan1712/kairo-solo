{{-- 2026-12-05: Modal Version History chuẩn Asana (UC12.02, BR05.02). Dùng chung cho Page ở Documents/Tab và biên bản họp.
     Khung lớn 1200×794: đầu trang icon + tiêu đề của phiên bản đang xem + nút đóng; thân 2 cột (trái: xem trước Rich Text
     chỉ đọc bằng Tiptap; phải 320px: danh sách nhóm theo ngày, Avatar, tên, badge Current, giờ lưu); đáy toàn chiều rộng với
     nút Restore this version (tắt khi đang chọn Current). --}}
<template x-if="$store.pageHistory && $store.pageHistory.open">
    <div id="page-history-modal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4 md:p-10"
         @click.self="$store.pageHistory.close()"
         @keydown.escape.window="!$event.defaultPrevented && ($event.preventDefault(), $store.pageHistory.close())">
        <div role="dialog" aria-modal="true" aria-labelledby="page-vh-title"
             class="panel-slide flex h-[min(794px,calc(100vh-5rem))] w-full max-w-[1200px] flex-col overflow-hidden rounded-[12px] border border-line-strong bg-bg shadow-[0_24px_60px_-12px_var(--shade)] max-md:h-[calc(100vh-2rem)] max-md:rounded-lg">

            {{-- Header: 72px, icon + tiêu đề đúng của phiên bản đang xem + nút đóng × --}}
            <header class="flex h-[72px] shrink-0 items-center justify-between gap-4 border-b border-line px-6 max-md:h-14 max-md:px-4">
                <div class="flex min-w-0 items-center gap-2">
                    <x-icon-js expr="$store.pageHistory.icon" :size="16" class="text-fg-3" />
                    <h2 id="page-vh-title" class="truncate text-[20px] font-medium leading-7 max-md:text-[17px]"
                        :class="!$store.pageHistory.activeTitle && 'text-fg-3'"
                        x-text="$store.pageHistory.activeTitle || 'Untitled page'"></h2>
                </div>
                <button type="button" class="btn btn-quiet btn-icon shrink-0" @click="$store.pageHistory.close()" aria-label="Close version history" title="Close (Esc)">
                    <x-icon name="x" :size="16" />
                </button>
            </header>

            {{-- Body: 2 cột ngang (trái xem trước Rich Text chỉ đọc, phải 320px danh sách phiên bản nhóm theo ngày) --}}
            <div class="flex min-h-0 flex-1 max-md:flex-col">
                {{-- Cột trái: preview toàn bộ định dạng của phiên bản đang chọn --}}
                <div class="min-w-0 flex-1 overflow-y-auto px-8 py-6 max-md:px-4 max-md:py-4">
                    <div x-show="$store.pageHistory.docState === 'loading' || $store.pageHistory.state === 'loading'" class="flex max-w-[720px] flex-col gap-3" aria-busy="true" aria-label="Loading version content">
                        @foreach ([45, 92, 78, 86, 60] as $w)
                            <div class="skeleton h-3.5" style="width: {{ $w }}%"></div>
                        @endforeach
                    </div>
                    <div x-show="$store.pageHistory.docState === 'error'" x-cloak role="alert" class="flex max-w-md items-start gap-3 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3.5 text-[13px]">
                        <x-icon name="triangle-alert" :size="16" class="mt-0.5 shrink-0 text-warn" />
                        <div>
                            <p class="font-semibold">Could not load this version</p>
                            <p class="mt-0.5 text-fg-2">Check your connection and try again.</p>
                            <x-btn size="sm" icon="refresh-cw" class="mt-2.5" @click="$store.pageHistory.select($store.pageHistory.selected)">Try again</x-btn>
                        </div>
                    </div>
                    <p x-show="$store.pageHistory.state === 'ready' && $store.pageHistory.docState === 'ready' && $store.pageHistory.activeEmpty" x-cloak class="text-[14px] text-fg-3">This version has no content.</p>
                    <div x-show="$store.pageHistory.state === 'ready' && $store.pageHistory.docState === 'ready' && !$store.pageHistory.activeEmpty" x-cloak>
                        <div data-vh-mount x-ignore class="rte rte-page text-[15px]"></div>
                    </div>
                </div>

                {{-- Cột phải: 320px, tiêu đề + dòng "Saved automatically every 30 minutes." + danh sách nhóm theo ngày --}}
                <aside aria-label="Version history list"
                       class="flex w-[320px] shrink-0 flex-col border-l border-line bg-panel p-4 max-md:h-56 max-md:w-full max-md:border-l-0 max-md:border-t"
                       @keydown.arrow-down.prevent="$store.pageHistory.step(1)"
                       @keydown.arrow-up.prevent="$store.pageHistory.step(-1)">
                    <div class="shrink-0">
                        <h3 class="text-[12px] font-medium leading-[18px] text-fg">Version History</h3>
                        <p class="text-[12px] leading-[18px] text-fg-3">Saved automatically every 30 minutes.</p>
                    </div>

                    <div class="-mx-1 mt-3 min-h-0 flex-1 overflow-y-auto px-1">
                        <div x-show="$store.pageHistory.state === 'loading'" class="flex flex-col gap-3 pt-1" aria-busy="true" aria-label="Loading version list">
                            @foreach ([55, 72, 64] as $w)
                                <div class="flex items-center gap-2 px-2 py-1.5">
                                    <div class="skeleton size-6 rounded-full"></div>
                                    <div class="skeleton h-3" style="width: {{ $w }}%"></div>
                                </div>
                            @endforeach
                        </div>

                        <div x-show="$store.pageHistory.state === 'error'" x-cloak role="alert" class="mt-1 flex items-start gap-2.5 rounded-lg border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]">
                            <x-icon name="triangle-alert" :size="15" class="mt-0.5 shrink-0 text-warn" />
                            <div>
                                <p class="font-semibold">Version history could not be loaded</p>
                                <p class="mt-0.5 text-[12px] text-fg-2">Check your connection. The page itself is up to date.</p>
                                <x-btn size="sm" icon="refresh-cw" class="mt-2" @click="$store.pageHistory.reload()">Try again</x-btn>
                            </div>
                        </div>

                        <div x-show="$store.pageHistory.state === 'ready'" x-cloak>
                            <template x-for="(g, gi) in $store.pageHistory.groups" :key="g.key">
                                <div :class="gi > 0 && 'mt-2.5'">
                                    <h4 class="pb-1 text-[12px] font-normal leading-[18px] text-fg-3" x-text="g.label"></h4>
                                    <ul class="space-y-0.5">
                                        <template x-for="r in g.items" :key="r.id">
                                            <li>
                                                <button type="button"
                                                        class="flex h-9 w-full items-center justify-between gap-2 rounded-[8px] px-2 text-left transition-colors"
                                                        :class="$store.pageHistory.selectedId === r.id ? 'bg-[color-mix(in_oklab,var(--fg)_11%,transparent)]' : 'hover:bg-hover'"
                                                        :aria-pressed="$store.pageHistory.selectedId === r.id"
                                                        :title="r.by + ' · ' + r.fullWhen"
                                                        @click="$store.pageHistory.select(r)">
                                                    <span class="flex min-w-0 items-center gap-2">
                                                        <x-avatar-js expr="r.by" :size="24" />
                                                        <span class="truncate text-[12px] font-medium leading-[18px] text-fg" x-text="r.by"></span>
                                                    </span>
                                                    <span class="flex shrink-0 items-center gap-2">
                                                        <span x-show="r.is_current" class="inline-flex h-5 items-center rounded-[4px] bg-accent-soft px-1.5 text-[12px] leading-5 text-accent-text">Current</span>
                                                        <span class="num text-[12px] leading-[18px]" :class="$store.pageHistory.selectedId === r.id ? 'text-fg-2' : 'text-fg-3'" x-text="r.time"></span>
                                                    </span>
                                                </button>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </template>

                            <div x-show="$store.pageHistory.next" class="pt-3">
                                <button type="button" class="btn btn-quiet btn-sm" @click="$store.pageHistory.older()">Show older</button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>

            {{-- Footer toàn chiều rộng (64px) chuẩn Asana: nút Restore this version bên phải --}}
            <footer class="flex h-16 shrink-0 items-center justify-end gap-3 border-t border-line px-8 max-md:h-14 max-md:px-4">
                <template x-if="$store.pageHistory.canRestore">
                    <button type="button"
                            class="btn h-9 rounded-[8px] px-3 text-[13px]"
                            :class="!$store.pageHistory.isCurrentSelected && !$store.pageHistory.restoring && $store.pageHistory.docState === 'ready' && 'btn-primary'"
                            :disabled="$store.pageHistory.isCurrentSelected || $store.pageHistory.restoring || $store.pageHistory.docState !== 'ready'"
                            @click="$store.pageHistory.restore()"
                            x-text="$store.pageHistory.restoring ? 'Restoring…' : 'Restore this version'"></button>
                </template>
                <template x-if="!$store.pageHistory.canRestore && $store.pageHistory.state === 'ready'">
                    <p class="text-[12px] text-fg-3">Read-only · You can view earlier versions but cannot restore them.</p>
                </template>
            </footer>
        </div>
    </div>
</template>
