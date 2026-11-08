{{-- Planner (bảng lập kế hoạch theo cột ngày, tách riêng khỏi Schedule từ 2026-11-08). Không nạp FullCalendar. --}}
<x-app-shell title="Planner" active="planner">
    <script>window.taskState = @js($state);</script>
    @include('planner.partials.board', ['cfg' => $cfg, 'waiting' => $waiting, 'calendars' => $calendars])
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
