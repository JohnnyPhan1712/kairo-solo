@props(['owner' => 't', 'align' => 'left'])
{{-- 2026-11-29: menu thêm tệp đính kèm của một việc (`owner` là biểu thức Alpine của việc): Upload a file, Add a link, Google Drive,
     Attach a page. Dùng chung panel việc và cột Attachments của List; Add a link, Attach a page mở ngay trong popup. --}}
@php($row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover')
{{-- Chọn hướng mở một lần lúc mở (popover): chừa sẵn chỗ cho bước Attach a page cao nhất, độ rộng cố định để không tràn mép --}}
<div class="contents" x-data>
<x-popover panel-class="w-64 p-1" :align="$align" :extra-h="180" {{ $attributes }}>
    <x-slot:trigger>{{ $trigger }}</x-slot:trigger>
    <div x-data="{ step: 'menu', lurl: '', lname: '', pq: '',
         pages() { return $store.tasks.pages.filter((p) => (p.scope === 'my' || p.scope === {{ $owner }}.project) && (p.title || 'Untitled page').toLowerCase().includes(this.pq.trim().toLowerCase())) } }" x-effect="open || (step = 'menu')">
        <ul x-show="step === 'menu'" role="menu" aria-label="Add an attachment">
            <li><button type="button" role="menuitem" class="{{ $row }}" @click="$refs.attachUp.click(); close()"><x-icon name="upload" :size="15" class="text-fg-3" />Upload a file</button></li>
            <li><button type="button" role="menuitem" class="{{ $row }}" @click="step = 'link'; lurl = lname = ''; $nextTick(() => $refs.url.focus())"><x-icon name="link" :size="15" class="text-fg-3" />Add a link</button></li>
            <li><button type="button" role="menuitem" class="{{ $row }}" @click="close(); $store.tasks.pickDrive({{ $owner }})"><x-icon name="google-drive" :size="15" />Google Drive</button></li>
            {{-- Đợt 14 (như "Attach knowledge" của Asana): Page cá nhân của mình hoặc Page của chính dự án này, lưu thành liên kết;
                 gắn là chia sẻ chỉ đọc cho người xem được việc --}}
            <li><button type="button" role="menuitem" class="{{ $row }}" @click="step = 'page'; pq = ''; $nextTick(() => $refs.q.focus())"><x-icon name="file-text" :size="15" class="text-fg-3" />Attach a page</button></li>
        </ul>
        <form x-show="step === 'link'" class="flex flex-col gap-2 p-1.5"
              @submit.prevent="if ($store.tasks.addLink({{ $owner }}, lurl, lname)) close(); else $dispatch('app-toast', 'Enter a web address, such as https://example.com')">
            <input x-ref="url" class="input" x-model="lurl" placeholder="https://…" aria-label="Link address" autocomplete="off">
            <input class="input" x-model="lname" placeholder="Title (optional)" aria-label="Link title" autocomplete="off">
            <div class="flex justify-end gap-2"><x-btn size="sm" @click="close()">Cancel</x-btn><x-btn variant="primary" size="sm" type="submit">Add</x-btn></div>
        </form>
        <div x-show="step === 'page'">
            <input x-ref="q" class="input mb-1" x-model="pq" placeholder="Find a page" aria-label="Find a page to attach" autocomplete="off">
            <ul class="max-h-56 overflow-y-auto" role="listbox" aria-label="Pages">
                <template x-for="p in step === 'page' ? pages() : []" :key="p.id">
                    <li><button type="button" role="option" class="{{ $row }}" @click="$store.tasks.attachPage({{ $owner }}, p); close()">
                        <x-icon-js expr="p.icon || 'file-text'" :size="15" class="text-fg-3" /><span class="min-w-0 truncate" x-text="p.title || 'Untitled page'"></span>
                        <span class="ml-auto shrink-0 text-[12px] text-fg-3" x-text="p.scope === 'my' ? 'My tasks' : $store.tasks.pname(p.scope)"></span>
                    </button></li>
                </template>
            </ul>
            <p x-show="step === 'page' && !pages().length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="pq.trim() ? 'No pages match' : 'No pages to attach. Make one in Documents.'"></p>
        </div>
    </div>
</x-popover>
<input type="file" multiple class="hidden" x-ref="attachUp" tabindex="-1" aria-hidden="true" @change="$store.tasks.upload({{ $owner }}, $event.target.files); $event.target.value = ''">
</div>
