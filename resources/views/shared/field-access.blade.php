{{-- Đợt 20: Field access của một field dự án (Chủ dự án mở từ menu cột "Field access and permissions"), gộp hai phần
     "Manage field access" và "Restrict value changes" của Asana thành một lựa chọn: ai sửa được giá trị và định nghĩa field.
     Sits inside taskView (accessForm, saveAccess). --}}
<div x-cloak x-show="accessForm" class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @keydown.escape.stop="accessForm = null" @mousedown.self="accessForm = null">
    <template x-if="accessForm">
        <form class="panel-slide w-full max-w-[28rem] rounded-lg border border-line-strong bg-panel shadow-[0_18px_40px_-10px_var(--shade)]" role="dialog" aria-modal="true" aria-labelledby="access-dialog-title" @submit.prevent="saveAccess()">
            <div class="flex h-12 items-center gap-2 border-b border-line px-5">
                <h2 id="access-dialog-title" class="truncate text-[15px] font-semibold" x-text="'Field access: ' + accessForm.f.name"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="accessForm = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </div>
            <fieldset class="flex flex-col gap-1 p-5">
                <legend class="mb-2 text-[13px] text-fg-2">Who can edit this field and its values on tasks</legend>
                <template x-for="o in [['all', 'Project members', 'Owners and editors (commenters and viewers never edit)'], ['owner', 'Only the project owner', 'Others see a lock on the field'], ['selected', 'Project owner and chosen members', 'Pick editors who can change it']]" :key="o[0]">
                    <label class="flex cursor-pointer items-start gap-3 rounded-md p-2 hover:bg-hover">
                        <input type="radio" class="mt-1" name="access" :value="o[0]" x-model="accessForm.access">
                        <span><span class="block text-[13px] font-semibold" x-text="o[1]"></span><span class="block text-[12px] text-fg-3" x-text="o[2]"></span></span>
                    </label>
                </template>
                <div x-show="accessForm.access === 'selected'" class="mt-2 ml-8 flex max-h-56 flex-col gap-0.5 overflow-auto">
                    <template x-for="n in accessEditors" :key="n">
                        <label class="flex cursor-pointer items-center gap-2 rounded-md px-2 py-1.5 text-[13px] hover:bg-hover">
                            <input type="checkbox" :value="n" x-model="accessForm.editors"><x-avatar-js expr="n" :size="20" /><span class="truncate" x-text="n"></span>
                        </label>
                    </template>
                    <p x-show="!accessEditors.length" class="px-2 text-[12px] text-fg-3">No editors in this project yet.</p>
                </div>
            </fieldset>
            <div class="flex justify-end gap-2 border-t border-line px-5 py-3">
                <x-btn size="sm" @click="accessForm = null">Cancel</x-btn>
                <x-btn type="submit" variant="primary" size="sm">Save</x-btn>
            </div>
        </form>
    </template>
</div>
