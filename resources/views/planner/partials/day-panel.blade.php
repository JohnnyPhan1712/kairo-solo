{{-- Đợt 8: ngăn lịch ngày bên phải, mở từ mọi trang như "Schedule day panel" của Super Productivity. Nội dung là trang Schedule
     chế độ Day thu gọn (/schedule?view=day&embed=1, planner/embed) trong iframe: dùng lại nguyên lưới, khối bận, kéo khối và
     bấm ô giờ trống để thêm việc, kéo việc từ view vào giờ (modules/day-panel.js). Nhớ trạng thái mở theo trình duyệt
     (kairo.day). $push: trang có view kéo việc được (My tasks, dự án, Planner) thì ngăn chen cạnh nội dung; trang khác thì
     ngăn phủ lên như ngăn Lịch. --}}
<aside id="day-panel" x-cloak x-show="day" aria-label="Today's schedule"
       x-data="{ src: null, keep(open) {
           try { localStorage.setItem('kairo.day', open ? '1' : '0') } catch {}
           if (open && !this.src) this.src = '{{ url('/schedule?view=day&embed=1') }}';
           else if (open && this.src) this.$nextTick(() => { try { this.$el.querySelector('iframe')?.contentWindow?.kairoSync?.checkNow?.('focus') } catch {} });
       } }"
       x-effect="keep(day)"
       class="{{ $push ? 'relative shrink-0' : 'fixed top-12 right-0 bottom-0 z-30 shadow-[-18px_0_40px_-20px_var(--shade)]' }} w-[440px] max-md:!fixed max-md:inset-x-0 max-md:top-12 max-md:bottom-0 max-md:z-30 max-md:w-full border-l border-line bg-panel flex flex-col min-h-0">
    {{-- Đợt 26 như SP: nút › ở mép trái giữa ngăn để thu ngăn lại --}}
    <button type="button" class="absolute left-0 top-1/2 z-20 grid max-md:hidden h-12 w-5 -translate-x-1/2 -translate-y-1/2 place-items-center rounded-md border border-line-strong bg-raised text-fg-2 hover:text-fg" @click="day = false" aria-label="Hide schedule" title="Hide schedule"><x-icon name="chevron-right" :size="14" /></button>
    {{-- Đợt 26 như SP: không có hàng tiêu đề; ‹ › nằm cùng hàng thứ ngày của lưới (planner/embed); đóng bằng nút trên thanh trên --}}
    <template x-if="src"><iframe :src="src" title="Today's schedule" class="flex-1 min-h-0 w-full border-0"></iframe></template>
</aside>
