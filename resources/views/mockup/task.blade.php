<x-shell title="Task details" active="projects">
    <div x-init="panel = 1"></div>
    @include('mockup._project-page')
    <x-slot:panel><x-detail-panel /></x-slot:panel>

    {{-- Mockup only, not part of the design: open History first, look at it as an editor or a viewer, make it load slowly or fail. --}}
    <script>
        document.addEventListener('alpine:init', () => Alpine.store('mockup', { tab: 'history', load: 'ok' }));
    </script>
    <div class="fixed bottom-5 left-5 z-[55] flex items-center gap-2 rounded-lg border border-dashed border-line-strong bg-raised/95 px-3 py-2 text-[12px] text-fg-3" aria-label="Mockup controls">
        <span class="font-semibold uppercase tracking-wide">Mockup</span>
        <label class="flex items-center gap-1.5">Role
            <select class="input h-7 w-24 py-0 text-[12px]" @change="$store.tasks.project('WDG').role = $event.target.value">
                <option value="owner">Owner</option><option value="editor">Editor</option><option value="viewer">Viewer</option>
            </select>
        </label>
        <label class="flex items-center gap-1.5">History
            <select class="input h-7 w-28 py-0 text-[12px]" @change="$store.mockup.load = $event.target.value; $dispatch('mockup-reload')">
                <option value="ok">Loads</option><option value="slow">Keeps loading</option><option value="fail">Fails</option>
            </select>
        </label>
    </div>
</x-shell>
