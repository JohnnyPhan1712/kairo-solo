{{-- A project screen: header, then the shared task view with the project-only view (Timeline). Used by
     project and task. --}}
<div class="h-full flex flex-col" x-data="taskView({ mode: 'project', code: 'WDG' })">
    @include('mockup._project-head')
    @include('mockup._task-view', ['project' => true])
</div>
