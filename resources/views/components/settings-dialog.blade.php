{{-- Đợt 25: Settings là hộp nổi trên trang đang xem như Asana (cột mục trái, nội dung phải; màu Kairo). Mỗi mục tải phần thân
     của trang Settings cũ (?partial=1, middleware SettingsPage); form trong hộp gửi bằng fetch với referrer là phần đó,
     nên lưu xong (hoặc báo lỗi) Laravel trả lại đúng phần đó và hộp vẫn mở. Mở bằng sự kiện open-settings (tên mục), hoặc
     ?settings=<mục> trên URL (link cũ được chuyển về My tasks kèm tham số này). Bỏ Personalization, Hacks (Navigation: Đợt 26). --}}
@php
    $sections = [
        'profile' => ['Profile', ['/profile']],
        'notifications' => ['Notifications', ['/settings/notifications']],
        'email' => ['Email forwarding', ['/settings/inbox-address']],
        'account' => ['Account', ['/settings/account']],
        'display' => ['Display', ['/settings/display']],
        'schedule' => ['Schedule', ['/settings/schedule']], // Đợt 26: giờ làm việc rời khỏi Profile
        'navigation' => ['Navigation', ['/settings/navigation']], // Đợt 26
        // 2026-11-29 (Q1): Asana không có mục Apps; ứng dụng đã cho phép, Google, link iCal và nguồn lịch chung một mục
        'integrations' => ['Integrations', ['/settings/apps', '/calendar-sources']],
    ];
@endphp
<div x-data="settingsDialog(@js(array_map(fn ($s) => $s[1], $sections)))" @open-settings.window="show($event.detail || 'profile')"
     @keydown.escape.window="sec && !$event.defaultPrevented && !document.querySelector('[data-sub-dialog]') && close()">
    <template x-if="sec">
        {{-- max-lg: hộp 1000px ở khổ 1024 vốn lấn vào lề, giữ nguyên như cũ từ 1024px --}}
        <div class="sheet-overlay fixed inset-0 z-50 grid max-lg:grid-cols-1 place-items-center bg-black/60 p-4" @mousedown.self="close()">
            <section role="dialog" aria-modal="true" aria-labelledby="set-title" class="sheet panel-slide flex h-[min(860px,92vh)] w-[1000px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <div class="flex items-center border-b border-line px-8 py-5 max-md:px-4 max-md:py-3">
                    <h2 id="set-title" class="text-[20px] font-semibold">Settings</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="close()" aria-label="Close"><x-icon name="x" :size="18" /></button>
                </div>
                <div class="flex min-h-0 flex-1 max-md:flex-col">
                    {{-- điện thoại: cột trái thành hàng tab cuộn ngang (Q3) --}}
                    <nav class="flex w-56 shrink-0 flex-col gap-0.5 border-r border-line px-4 py-3 max-md:w-auto max-md:flex-row max-md:overflow-x-auto max-md:border-r-0 max-md:border-b max-md:px-3 max-md:py-2" aria-label="Settings">
                        @foreach ($sections as $k => [$label])
                            <button type="button" class="flex h-8 w-full items-center rounded-md px-3 text-left text-[14px] max-md:w-auto max-md:shrink-0 max-md:whitespace-nowrap" :class="sec === '{{ $k }}' ? 'bg-accent-soft font-semibold text-accent-text' : 'text-fg-2 hover:bg-hover hover:text-fg'"
                                    :aria-current="sec === '{{ $k }}' ? 'page' : null" @click="show('{{ $k }}')">{{ $label }}</button>
                        @endforeach
                    </nav>
                    <div class="relative min-w-0 flex-1 overflow-y-auto" @submit="submit($event)">
                        <div x-show="loading" class="flex flex-col gap-4 p-8" aria-busy="true" aria-label="Loading">
                            @foreach ([70, 50, 62] as $w)<div class="skeleton h-4" style="width: {{ $w }}%"></div>@endforeach
                        </div>
                        <div x-show="failed" x-cloak role="alert" class="p-8 text-[13px] text-fg-2">This section could not be loaded. <button type="button" class="text-accent-text hover:underline" @click="show(sec)">Try again</button></div>
                        <template x-for="(p, i) in parts" :key="sec + i">
                            <div :data-part="p.url" x-part-html="p.html" :class="i && 'border-t border-line'"></div>
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </template>
</div>
