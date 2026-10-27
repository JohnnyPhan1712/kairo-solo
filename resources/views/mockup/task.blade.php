<x-shell title="Task details" active="projects">
    <div x-init="panel = 1"></div>
    @include('mockup._project-page')
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-shell>
