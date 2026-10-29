{{-- Schedule (UC22–UC24, màn mở mặc định). Dùng lại thẳng mockup/_planner với dữ liệu của PlannerService::schedule; lưới
     là resources/js/planner.js, móc lưu về máy chủ ở modules/planner.js. window.taskState (My tasks) cho store "tasks":
     panel chi tiết, hàng Due, bộ lọc Waiting, thanh đang làm. --}}
<x-app-shell title="Schedule" active="schedule">
    <script>window.taskState = @js($state);</script>
    @include('mockup._planner', ['cfg' => $cfg, 'waiting' => $waiting, 'calendars' => $calendars])
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
