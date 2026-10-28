@php
    use App\Support\MockData;
    $u = MockData::user();
@endphp
<x-shell title="My tasks" active="my-tasks">
<div class="h-full flex flex-col" x-data="taskView({ mode: 'my', schedule: '{{ url('/mockup/schedule') }}' })">
    <div class="flex items-center gap-3 px-6 pt-5 shrink-0">
        <x-avatar :name="$u['name']" :size="32" />
        <h1 class="text-xl font-semibold tracking-tight">My tasks</h1>
        <a href="{{ url('/mockup/trash') }}" class="btn btn-quiet btn-icon ml-auto" aria-label="Trash" title="Trash: deleted in the last 30 days"><x-icon name="trash-2" :size="16" /></a>
    </div>

    @include('mockup._task-view')
</div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>

    {{-- Mockup only, not part of the design: make Undo fail as if the project was archived meanwhile (UC40 3a). --}}
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('mockup', { undo: 'ok' }));
    </script>
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Undo
            <select class="input h-7 w-28 py-0 text-[12px]" @change="$store.mockup.undo = $event.target.value">
                <option value="ok">Works</option><option value="fail">Fails</option>
            </select>
        </label>
    </div>
</x-shell>
