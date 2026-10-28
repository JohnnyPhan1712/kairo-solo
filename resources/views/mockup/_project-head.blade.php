{{-- Project header. Sits inside x-data="taskView(...)" (see _project-page); the tabs come next, from _task-view. --}}
<div data-route="1" class="shrink-0" x-data="{ share: false }" @keydown.escape.window="share = false" @open-share.window="share = true">
    <div class="flex items-end justify-between gap-4 px-6 pt-5">
        <div class="min-w-0">
            <p class="text-[12px] text-fg-3"><a href="{{ url('/mockup/projects') }}" class="hover:text-fg-2 hover:underline underline-offset-2">Projects</a> / Web Dev Group Project</p>
            <h1 class="mt-1 flex items-center gap-2.5 text-xl font-semibold tracking-tight"><x-chip code="WDG" />Web Dev Group Project</h1>
        </div>
        <div class="flex items-center gap-2">
            <div class="flex -space-x-1.5">@foreach (collect(\App\Support\MockData::members())->pluck('name') as $m)<x-avatar :name="$m" :size="26" class="ring-2 ring-bg" />@endforeach</div>
            {{-- Project menu: Import CSV for owners and editors (UC38) --}}
            <x-popover panel-class="w-52 p-1" align="right" x-show="$store.tasks.canTalk('WDG')">
                <x-slot:trigger>
                    <button type="button" class="btn btn-quiet btn-icon" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Project actions" title="Project actions"><x-icon name="ellipsis" :size="16" /></button>
                </x-slot:trigger>
                <a href="{{ url('/mockup/import') }}" class="flex h-8 w-full items-center gap-2 rounded px-2 text-[13px] hover:bg-hover"><x-icon name="file-up" :size="15" class="text-fg-3" />Import CSV</a>
            </x-popover>
            {{-- Activity (UC42): a panel on the right, like Options; not a tab --}}
            <button type="button" class="btn btn-quiet btn-icon" @click="act ? (act = false) : showActivity('')" :aria-expanded="act" aria-controls="project-activity" aria-label="Activity" title="Activity: every change in the project"><x-icon name="history" :size="16" /></button>
            <button type="button" class="btn btn-primary" @click="share = true"><x-icon name="user-plus" :size="16" />Share</button>
        </div>
    </div>
    <x-share-dialog name="Web Dev Group Project" />
</div>
