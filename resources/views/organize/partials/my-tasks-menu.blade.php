{{-- Đợt 25: menu ⌄ cạnh "My tasks" như Asana (Add tasks via email, Sync/Export ›), bỏ Add tasks via AI và Google Sheets.
     Nằm trong taskView (mode my): CSV mở hộp Export đặt sẵn All tasks, All columns; Print là printView().
     Ba mục lịch cùng một link .ics cá nhân (Settings › Integrations), chỉ khác cách thêm vào từng ứng dụng. --}}
@php
    $user = auth()->user();
    $address = \App\Services\EmailToTaskService::address($user);
    $ics = route('calendar.export', $user->calendar_token);
    $row = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $apps = [
        'outlook' => ['Sync to Outlook Calendar', 'In Outlook on the web, open Calendar, choose Add calendar › Subscribe from web, paste the link and name the calendar.'],
        'google' => ['Google Calendar', 'In Google Calendar, next to Other calendars press + › From URL, paste the link and press Add calendar.'],
        'ical' => ['iCal and other calendars', 'In Apple Calendar choose File › New Calendar Subscription and paste the link. Any calendar app that subscribes to a URL (.ics) works the same way.'],
    ];
@endphp
<div x-data="{ mail: false, cal: null, copied: false, copy(v) { navigator.clipboard.writeText(v).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1600) }) } }" class="flex items-center">
    <x-popover panel-class="w-56 p-1">
        <x-slot:trigger>
            <button type="button" class="grid size-6 place-items-center rounded-md text-fg-2 hover:bg-hover hover:text-fg" :class="open && 'bg-hover text-fg'" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="My tasks actions" title="My tasks actions"><x-icon name="chevron-down" :size="16" /></button>
        </x-slot:trigger>
        <div role="menu" aria-label="My tasks actions" x-data="{ sub: false }">
            <button type="button" role="menuitem" class="{{ $row }}" @click="close(); mail = true">Add tasks via email</button>
            <div class="relative" @mouseenter="sub = true" @mouseleave="sub = false">
                <button type="button" role="menuitem" class="{{ $row }}" @click="sub = !sub" :aria-expanded="sub" aria-haspopup="menu">Sync/Export<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                <div x-show="sub" x-cloak class="absolute left-full top-0 ml-1 w-60 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" role="menu" aria-label="Sync/Export">
                    @foreach ($apps as $key => [$label])
                        <button type="button" role="menuitem" class="{{ $row }}" @click="close(); cal = '{{ $key }}'"><x-icon name="calendar" :size="15" class="text-fg-3" />{{ $label }}</button>
                    @endforeach
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exp = { rows: 'all', cols: 'all', subs: false }">CSV</button>
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); printView()">Print</button>
                </div>
            </div>
        </div>
    </x-popover>

    {{-- Như hộp "Add tasks via email" của Asana --}}
    <template x-if="mail">
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" @click.self="mail = false" @keydown.escape.window="mail = false" x-init="$nextTick(() => $el.querySelector('button').focus())">
            <section role="dialog" aria-modal="true" aria-labelledby="mail-title" class="panel-slide w-[540px] max-w-full rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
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
                        <li>Each project has its own address too, to add the task straight to that project</li>
                    </ul>
                    <a href="{{ url('/settings/inbox-address') }}" class="mt-4 inline-block text-accent-text hover:underline">Learn more</a>
                </div>
            </section>
        </div>
    </template>

    {{-- Sync to calendar: cùng link .ics, mỗi ứng dụng một hướng dẫn --}}
    <template x-if="cal">
        <div class="fixed inset-0 z-50 grid place-items-center bg-black/55 p-4" @click.self="cal = null" @keydown.escape.window="cal = null" x-init="$nextTick(() => $el.querySelector('button').focus())">
            <section role="dialog" aria-modal="true" aria-labelledby="cal-title" class="panel-slide w-[540px] max-w-full rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
                <div class="flex items-center border-b border-line px-6 py-4">
                    <h2 id="cal-title" class="text-[17px] font-semibold" x-text="{{ \Illuminate\Support\Js::from(['outlook' => 'Sync to Outlook Calendar', 'google' => 'Sync to Google Calendar', 'ical' => 'Sync to iCal and other calendars']) }}[cal]"></h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="cal = null" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="flex flex-col gap-3 px-6 py-5 text-[13px]">
                    <p class="text-fg-2" x-text="{{ \Illuminate\Support\Js::from(array_map(fn ($a) => $a[1], $apps)) }}[cal]"></p>
                    <div class="flex items-center gap-2">
                        <input class="input num h-9 flex-1" readonly value="{{ $ics }}" aria-label="Calendar link" @focus="$el.select()">
                        <button type="button" class="btn h-9" @click="copy(@js($ics))"><x-icon name="copy" :size="14" /><span x-text="copied ? 'Copied' : 'Copy'"></span></button>
                    </div>
                    <p class="text-[12px] text-fg-3">Your open tasks that have a due date, from My tasks and your projects. Calendars refresh the link on their own, usually every few hours. Keep it private: anyone with it can see your tasks.</p>
                </div>
            </section>
        </div>
    </template>
</div>
