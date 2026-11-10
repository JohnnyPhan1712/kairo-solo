{{-- Đợt 8: ngăn lịch ngày bên phải, mở từ mọi trang như "Schedule day panel" của Super Productivity. Nội dung là trang Schedule
     chế độ Day thu gọn (/schedule?view=day&embed=1, planner/embed) trong iframe: dùng lại nguyên lưới, khối bận, kéo khối và
     bấm ô giờ trống để thêm việc, kéo việc từ view vào giờ (modules/day-panel.js). Nhớ trạng thái mở theo trình duyệt
     (kairo.day). $push: trang có view kéo việc được (My tasks, dự án, Planner) thì ngăn chen cạnh nội dung; trang khác thì
     ngăn phủ lên như ngăn Lịch. --}}
<aside id="day-panel" x-cloak x-show="day" aria-label="Today's schedule"
       x-data="{ src: null, keep(open) {
           try { localStorage.setItem('kairo.day', open ? '1' : '0') } catch {}
           if (open && !this.src) this.src = '{{ url('/schedule?view=day&embed=1') }}';
       } }"
       x-effect="keep(day)"
       class="{{ $push ? 'shrink-0' : 'fixed top-12 right-0 bottom-0 z-30 shadow-[-18px_0_40px_-20px_oklch(0_0_0/0.75)]' }} w-[360px] border-l border-line bg-bg flex flex-col min-h-0">
    <div class="flex items-center gap-1 h-10 pl-4 pr-2 border-b border-line shrink-0">
        <h2 class="text-[13px] font-semibold">Schedule</h2>
        <a href="{{ url('/schedule') }}" class="btn btn-quiet btn-icon btn-sm ml-auto" aria-label="Open the Schedule page" title="Open the Schedule page"><x-icon name="maximize-2" :size="15" /></a>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="day = false" aria-label="Close the schedule"><x-icon name="x" :size="15" /></button>
    </div>
    <template x-if="src"><iframe :src="src" title="Today's schedule" class="flex-1 min-h-0 w-full border-0"></iframe></template>
</aside>
