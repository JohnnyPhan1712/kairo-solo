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
        'integrations' => ['Integrations', ['/calendar-sources', '/settings/calendar-export']],
        'apps' => ['Apps', ['/settings/apps']], // MCP: ứng dụng đã kết nối (Claude)
    ];
@endphp
<div x-data="settingsDialog(@js(array_map(fn ($s) => $s[1], $sections)))" @open-settings.window="show($event.detail || 'profile')"
     @keydown.escape.window="sec && !$event.defaultPrevented && close()">
    <template x-if="sec">
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/60 p-4" @mousedown.self="close()">
            <section role="dialog" aria-modal="true" aria-labelledby="set-title" class="panel-slide flex h-[min(860px,92vh)] w-[1000px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
                <div class="flex items-center border-b border-line px-8 py-5">
                    <h2 id="set-title" class="text-[20px] font-semibold">Settings</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="close()" aria-label="Close"><x-icon name="x" :size="18" /></button>
                </div>
                <div class="flex min-h-0 flex-1">
                    <nav class="w-56 shrink-0 border-r border-line py-3" aria-label="Settings">
                        @foreach ($sections as $k => [$label])
                            <button type="button" class="relative flex h-9 w-full items-center px-8 text-left text-[14px] hover:text-fg" :class="sec === '{{ $k }}' ? 'font-semibold text-fg before:absolute before:inset-y-0 before:left-0 before:w-0.5 before:bg-fg' : 'text-fg-2'"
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
