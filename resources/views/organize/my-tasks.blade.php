{{-- UC11. Chép từ mockup/my-tasks; dùng lại thẳng các phần của mockup (_task-view, detail-panel), dữ liệu thật trong
     window.taskState (MyTasksService), thay đổi được modules/organize.js đồng bộ về máy chủ. --}}
<x-app-shell title="My tasks" active="my-tasks">
    <script>window.taskState = @js($state);</script>
    <div class="h-full flex flex-col" x-data="taskView({ mode: 'my', schedule: '{{ url('/schedule') }}' })">
        <div class="flex items-center gap-2 px-6 pt-5 shrink-0">
            <x-avatar :name="auth()->user()->name" :size="32" />
            <h1 class="text-xl font-semibold tracking-tight">My tasks</h1>
            @include('organize.partials.my-tasks-menu')
        </div>

        @include('mockup._task-view')
    </div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
