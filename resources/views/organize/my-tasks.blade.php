{{-- UC03.01. Chép từ mockup/my-tasks; dùng view chung shared/task-view và components/detail-panel, dữ liệu thật trong
     window.taskState (MyTasksService), thay đổi được modules/organize.js đồng bộ về máy chủ. --}}
<x-app-shell title="My tasks" active="my-tasks">
    <script>window.taskState = @js($state);</script>
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <div class="h-full flex flex-col" x-data="taskView({ mode: 'my', schedule: '{{ url('/schedule') }}' })">
        <div class="flex items-center gap-2 px-6 pt-3 shrink-0">
            <x-avatar :name="auth()->user()->name" :size="28" />
            <h1 class="text-xl font-semibold tracking-tight">My tasks</h1>
            @include('organize.partials.my-tasks-menu')
        </div>

        @include('shared.task-view')
    </div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
