{{-- Đợt 25: menu ⌄ cạnh "My tasks" như Asana (Add tasks via email, Sync/Export ›), bỏ Add tasks via AI và Google Sheets.
     Nằm trong taskView (mode my): CSV mở hộp Export đặt sẵn All tasks, All columns; Print là printView().
     2026-11-27: bỏ link .ics; mục Google Calendar mở Settings › Integrations (Kairo tự ghi Due lên lịch chính).
     2026-11-28: địa chỉ chung x@ như Asana (nhận ra người qua email gửi); địa chỉ có mã ở Settings › Inbox address. --}}
@php
    $user = auth()->user();
    $address = \App\Services\EmailToTaskService::shared();
    $row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
@endphp
<div x-data="{ mail: false, copied: false, copy(v) { navigator.clipboard.writeText(v).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1600) }) } }" class="flex items-center">
    <x-popover panel-class="w-56 p-1">
        <x-slot:trigger>
            <button type="button" class="grid size-6 place-items-center rounded-md text-fg-2 hover:bg-hover hover:text-fg" :class="open && 'bg-hover text-fg'" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="My tasks actions" title="My tasks actions"><x-icon name="chevron-down" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="My tasks actions" x-data="{ sub: false }">
            <button type="button" role="menuitem" class="{{ $row }}" @click="close(); mail = true">Add tasks via email</button>
            <div class="relative" @mouseenter="sub = true" @mouseleave="sub = false">
                <button type="button" role="menuitem" class="{{ $row }}" @click="sub = !sub" :aria-expanded="sub" aria-haspopup="menu">Sync/Export<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                <div x-show="sub" x-cloak x-fit-sub class="absolute left-full top-0 ml-1 w-60 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]" role="menu" aria-label="Sync/Export">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); $dispatch('open-settings', 'integrations')"><x-icon name="calendar" :size="15" class="text-fg-3" />Google Calendar</button>
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exp = { rows: 'all', cols: 'all', subs: false }">CSV</button>
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); printView()">Print</button>
                </div>
            </div>
        </div>
    </x-popover>

    {{-- Như hộp "Add tasks via email" của Asana --}}
    <template x-if="mail">
        <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @click.self="mail = false" @keydown.escape.window="mail = false" x-init="$nextTick(() => $el.querySelector('button').focus())">
            <section role="dialog" aria-modal="true" aria-labelledby="mail-title" class="panel-slide w-[540px] max-w-full rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <div class="flex items-center border-b border-line px-6 py-4">
                    <h2 id="mail-title" class="text-[17px] font-semibold">Add tasks via email</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="mail = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="px-6 py-5 text-[13px]">
                    <p>You can add a task to this list by sending an email to:
                        <button type="button" class="font-semibold text-accent-text hover:underline" @click="copy(@js($address))" title="Copy">{{ $address }}</button>
                        <span x-show="copied" x-cloak class="ml-1 text-fg-3">Copied</span></p>
                    <ul class="mt-3 list-disc space-y-1 pl-6 text-fg-2">
                        <li>The subject will be the task name</li>
                        <li>The body will be the task description</li>
                        <li>All email attachments will be attached to the task</li>
                        <li>Send it from {{ $user->email }} or another email you confirmed in Settings › Account, with this address in To or Cc (not Bcc)</li>
                        <li>Each project has its own address too, in the project's menu › Add tasks via email</li>
                    </ul>
                    <a href="{{ url('/settings/inbox-address') }}" class="mt-4 inline-block text-accent-text hover:underline">Learn more</a>
                </div>
            </section>
        </div>
    </template>
</div>
