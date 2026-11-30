{{-- Schedule (UC06.01–UC06.03, màn mở mặc định). Dùng lại planner/partials/grid với dữ liệu của PlannerService::schedule; lưới
     là resources/js/planner.js, móc lưu về máy chủ ở modules/planner.js. window.taskState (My tasks) cho store "tasks":
     panel chi tiết, hàng Due, bộ lọc Waiting, thanh đang làm. --}}
<x-app-shell title="Schedule" active="schedule">
    <script>window.taskState = @js($state);</script>
    @include('planner.partials.grid', ['cfg' => $cfg, 'waiting' => $waiting, 'calendars' => $calendars])
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
