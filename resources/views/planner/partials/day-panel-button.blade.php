{{-- Đợt 8 (theo Super Productivity "Schedule day panel"): nút đồng hồ trên thanh trên bật/tắt ngăn lịch ngày (biến day của <body>),
     ngăn ở planner/partials/day-panel. 2026-12-02: tắt Schedule ở Settings › Navigation thì nút, ngăn cũng ẩn. --}}
<button type="button" class="btn btn-quiet btn-icon" x-data="{ on: @js($on) }" x-show="on" @unless ($on) x-cloak @endunless :class="day && 'bg-hover'"
        @nav-changed.window="on = $event.detail.find((n) => n.key === 'schedule').on; if (!on) day = false" @click="day = !day; if (day) drawer = panel = null" :aria-expanded="day" aria-controls="day-panel"
        aria-label="Today's schedule" title="Today's schedule">
    <x-icon name="clock" :size="17" />{{-- vòng tròn kín nên nhỏ hơn 2px mới cân với icon Lịch 19px --}}
</button>
