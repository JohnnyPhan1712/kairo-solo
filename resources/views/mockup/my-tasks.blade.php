@php
    use App\Support\MockData;
    $u = MockData::user();
@endphp
<x-shell title="My tasks" active="my-tasks">
<div class="h-full flex flex-col" x-data="taskView({ mode: 'my', schedule: '{{ url('/mockup/schedule') }}' })">
    <div class="flex items-center gap-3 px-6 pt-5 shrink-0">
        <x-avatar :name="$u['name']" :size="32" />
        <h1 class="text-xl font-semibold tracking-tight">My tasks</h1>
    </div>

    @include('mockup._task-view')
</div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-shell>
