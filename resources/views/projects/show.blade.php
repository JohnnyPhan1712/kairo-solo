{{-- Trang dự án (UC11 ở dự án, FR10). Chép từ mockup/_project-page và _project-head; dùng lại thẳng mockup/_task-view
     (panel Activity UC42 là mockup/_activity, dữ liệu qua taskSync.activity). --}}
<x-app-shell :title="$project->name" active="projects">
    <script>window.taskState = @js($state);</script>
    <div class="h-full flex flex-col" x-data="taskView({ mode: 'project', code: '{{ $project->id }}', evidence: '{{ route('projects.contribution.export', ['project' => $project, 'format' => 'pdf']) }}' })">
        <div data-route="{{ $state['projects']->firstWhere('code', (string) $project->id)['route'] ?? 3 }}" class="shrink-0" x-data="projectHead({{ $project->id }}, @js($project->name))">
            <div class="flex items-end justify-between gap-4 px-6 pt-5">
                <div class="min-w-0">
                    <p class="text-[12px] text-fg-3"><a href="{{ route('projects.index') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Projects</a> / <span x-text="name"></span></p>
                    <h1 class="mt-1 flex items-center gap-2.5 text-xl font-semibold tracking-tight">
                        <span class="dot-route"></span>
                        @if ($role === 'owner')
                            {{-- UC15 1a: Chủ dự án đổi tên tại chỗ --}}
                            <button type="button" x-show="!editing" class="rounded px-1 -mx-1 hover:bg-hover" @click="start()" title="Rename the project" x-text="name"></button>
                            <input x-show="editing" x-cloak x-ref="name" x-model="draft" maxlength="100" class="input h-9 w-80 text-xl font-semibold" aria-label="Project name"
                                   @keydown.enter.prevent="save()" @keydown.escape.stop="editing = false" @blur="save()">
                        @else
                            <span x-text="name"></span>
                        @endif
                        @if ($project->archived_at)<span class="badge"><x-icon name="lock" :size="11" />Archived · read-only</span>@endif
                    </h1>
                </div>
                <div class="flex items-center gap-2" x-data="{ share: @js(request()->has('share')) }" @keydown.escape.window="share = false">
                    <div class="flex -space-x-1.5" aria-label="Members">
                        @foreach ($members as $m)<x-avatar :name="$m->name" :size="26" class="ring-2 ring-bg" />@endforeach
                    </div>
                    <button type="button" class="btn btn-quiet btn-icon" @click="act ? (act = false) : showActivity('')" :aria-expanded="act" aria-controls="project-activity" aria-label="Activity" title="Activity: every change in the project"><x-icon name="history" :size="16" /></button>
                    {{-- 2026-11-05: lưu cấu trúc dự án (section, field, tab đã lưu, mốc) thành mẫu của mình, chọn lại ở New project --}}
                    <div class="relative" @click.outside="tpl = null" @keydown.escape.stop="tpl = null">
                        <button type="button" class="btn btn-quiet btn-icon" @click="tpl = tpl === null ? name : null" :aria-expanded="tpl !== null" aria-haspopup="dialog" aria-label="Save as template" title="Save as template"><x-icon name="bookmark-plus" :size="16" /></button>
                        <form x-cloak x-show="tpl !== null" role="dialog" aria-label="Save as template" @submit.prevent="saveTemplate()"
                              class="panel-slide absolute right-0 top-full z-40 mt-1.5 flex w-80 flex-col gap-2.5 rounded-lg border border-line-strong bg-raised p-4 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]"
                              x-effect="tpl !== null && $nextTick(() => $refs.tplName.select())">
                            <h2 class="text-[14px] font-semibold">Save as template</h2>
                            <p class="text-[12px] text-fg-3">Keeps the sections, fields, saved views and milestones (without dates), not the tasks or members. Only you see your templates. Saving under the name of one you have replaces it.</p>
                            <label class="flex flex-col gap-1"><span class="text-[12px] font-semibold text-fg-3">Template name</span>
                                <input x-ref="tplName" x-model="tpl" maxlength="100" class="input h-9" required></label>
                            <div class="flex justify-end gap-2">
                                <button type="button" class="btn btn-quiet btn-sm" @click="tpl = null">Cancel</button>
                                <button type="submit" class="btn btn-primary btn-sm" :disabled="!tpl || !tpl.trim()">Save template</button>
                            </div>
                        </form>
                    </div>
                    <button type="button" class="btn btn-primary" @click="share = true"><x-icon name="user-plus" :size="16" />Share</button>
                    @include('projects.partials.share', ['project' => $project])
                </div>
            </div>
        </div>
        @include('mockup._task-view', ['project' => true])
    </div>
    <x-slot:panel><x-detail-panel /></x-slot:panel>
</x-app-shell>
