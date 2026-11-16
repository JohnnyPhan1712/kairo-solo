{{-- Trang dự án (UC11 ở dự án, FR10). Chép từ mockup/_project-page và _project-head; dùng lại thẳng mockup/_task-view
     (panel Activity UC39 là mockup/_activity, dữ liệu qua taskSync.activity). Đầu trang: projects/partials/head (Đợt 25). --}}
<x-app-shell :title="$project->name" :active="'project:' . $project->id">{{-- Đợt 26 như Asana: sáng dự án ở Starred, không sáng mục Projects --}}
    <script>window.taskState = @js($state);</script>
    <div class="h-full flex flex-col" x-data="taskView({ mode: 'project', code: '{{ $project->id }}', evidence: '{{ route('projects.contribution.export', ['project' => $project, 'format' => 'pdf']) }}' })">
        @include('projects.partials.head')
        @include('mockup._task-view', ['project' => true])
    </div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
