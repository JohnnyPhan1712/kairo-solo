{{-- 2026-12-02, như Asana: Delete field của cột Actual time hỏi lại rồi tắt Time tracking của chỗ này (BR07.01); giờ đã ghi giữ nguyên.
     Sits inside taskView (askTime, removeTime). --}}
<div x-cloak x-show="askTime" class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @keydown.escape.stop="askTime = false" @mousedown.self="askTime = false">
    <template x-if="askTime">
        <div class="panel-slide w-full max-w-[28rem] rounded-lg border border-line-strong bg-panel shadow-[0_18px_40px_-10px_var(--shade)]" role="dialog" tabindex="-1" aria-modal="true" aria-labelledby="time-remove-title">
            <div class="flex h-12 items-center gap-2 border-b border-line px-5">
                <h2 id="time-remove-title" class="text-[15px] font-semibold">Remove Actual time</h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="askTime = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </div>
            <div class="flex flex-col gap-2 px-5 py-4 text-[13px] text-fg-2">
                <p x-show="mode === 'my'">This turns off time tracking in My tasks. Projects that track time are not changed.</p>
                <p x-show="mode === 'project'">This turns off time tracking in this project for everyone. Its Budget, the time on the Dashboard and its time on Timesheets are hidden too, and a timer running on its tasks is not saved.</p>
                <p>The logged time is kept: add Time tracking again to see it.</p>
            </div>
            <div class="flex items-center justify-end gap-2 border-t border-line px-5 py-3">
                <button type="button" class="btn btn-sm" x-init="$nextTick(() => $el.focus())" @click="askTime = false">Cancel</button>
                <x-btn variant="danger" size="sm" @click="removeTime()"><span x-text="mode === 'my' ? 'Remove from My tasks' : 'Remove from this project'"></span></x-btn>
            </div>
        </div>
    </template>
</div>
