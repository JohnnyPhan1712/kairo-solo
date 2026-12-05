{{-- Schedule meeting (BR11.11): sự kiện trên Google Calendar của mình, mời thành viên dự án đã chọn. Dùng ở view Meetings của dự án
     (shared/meetings, meetingList) và Create ở thanh trên ($picker: thêm ô chọn dự án, meetingScheduler); logic: scheduleForm ở modules/meetings.js --}}
@php
    $picker ??= false;
    $overlay ??= 'fixed inset-0 z-50 grid grid-cols-1 place-items-start bg-black/55 pt-[14vh]';
    $dialog ??= 'panel-slide mx-auto w-[480px] max-w-[calc(100%-2rem)] rounded-lg border border-line-strong bg-panel p-5 shadow-[0_24px_60px_-12px_var(--shade)]';
@endphp
<template x-if="form">
    <div class="sheet-overlay {{ $overlay }} !pt-[8vh] max-md:!pt-0" @click.self="form = null" @keydown.escape.window="form = null">
        <section role="dialog" aria-modal="true" aria-labelledby="mt-sch-h" class="sheet {{ $dialog }} !w-[520px] max-md:!w-full max-md:!max-w-none">
            <div class="flex items-center"><h2 id="mt-sch-h" class="text-[17px] font-semibold" x-text="form.id ? 'Edit meeting' : 'Schedule meeting'"></h2>
                <button type="button" class="btn btn-quiet btn-icon btn-sm ml-auto" @click="form = null" aria-label="Close"><x-icon name="x" :size="16" /></button></div>
            @if ($picker)
                <label class="mt-3 flex flex-col gap-1 text-[12px] text-fg-3">Project
                    <select id="mt-sch-project" class="input h-9 text-[14px] text-fg" @change="pick($event.target.value)">
                        <option value="" disabled :selected="!pid">Pick a project</option>
                        <template x-for="p in projects" :key="p.id"><option :value="String(p.id)" x-text="p.name" :selected="String(p.id) === pid"></option></template>
                    </select></label>
                <p x-show="!pid || loading" class="mt-3 text-[13px] text-fg-3" x-text="loading ? 'Loading…' : 'It shows in the project\'s Upcoming meetings, and you can invite its members.'"></p>
            @endif
            <template x-if="{{ $picker ? 'pid && !loading && !canSchedule' : '!canSchedule' }}">
                <div class="mt-3 text-[13px]">
                    <p class="text-fg-3" x-text="google?.reconnect ? 'Google access to ' + google.email + ' ended. Connect again so Kairo can put meetings on your Google Calendar.'
                        : 'Connect Google so Kairo can put the meeting on your Google Calendar and send the invites.'"></p>
                    <div class="mt-4 flex justify-end gap-2"><x-btn size="sm" @click="form = null">Cancel</x-btn><a href="{{ url('/google/connect') }}" class="btn btn-primary btn-sm" x-text="google ? 'Reconnect Google' : 'Connect Google'"></a></div>
                </div>
            </template>
            <template x-if="{{ $picker ? 'pid && !loading && canSchedule' : 'canSchedule' }}">
                <form @submit.prevent="schedule()" class="text-[13px]">
                    <p class="mt-1 text-fg-3" x-text="form.id ? 'Changes go to your Google Calendar and Google tells the guests.' : 'It goes on your Google Calendar and shows in this project\'s Upcoming meetings.'"></p>
                    <label class="mt-4 flex flex-col gap-1 text-[12px] text-fg-3">Title<input id="mt-sch-title" class="input h-9 text-[14px] text-fg" x-model="form.title" maxlength="255" required></label>
                    <div class="mt-3 flex items-end gap-2">
                        <div class="flex min-w-0 flex-1 flex-col gap-1 text-[12px] text-fg-3"><span aria-hidden="true">Date</span><x-date-field x-model="form.date" min="form.today" label="'Date'" class="w-full" /></div>
                        <label class="flex flex-col gap-1 text-[12px] text-fg-3">Start
                            <select class="input h-9 w-24 num text-fg" @change="setStart($event.target.value)"><template x-for="t in times" :key="t"><option :value="t" x-text="t" :selected="t === form.start"></option></template></select></label>
                        <span class="pb-2 text-fg-3" aria-hidden="true">–</span>
                        <label class="flex flex-col gap-1 text-[12px] text-fg-3">End
                            <select class="input h-9 w-24 num text-fg" @change="form.end = $event.target.value"><template x-for="t in times" :key="t"><option :value="t" x-text="t" :selected="t === form.end"></option></template></select></label>
                    </div>
                    <div class="mt-3 flex items-center justify-between text-[12px] text-fg-3"><span id="mt-sch-guests">Guests · project members</span>
                        <button type="button" x-show="members.length" class="text-accent-text hover:underline" @click="form.guests = form.guests.length === members.length ? [] : members.map((m) => m.id)" x-text="form.guests.length === members.length ? 'Clear all' : 'Select all'"></button></div>
                    <ul class="mt-1 max-h-48 overflow-y-auto rounded-md border border-line" aria-labelledby="mt-sch-guests" x-show="members.length">
                        <template x-for="m in members" :key="m.id">
                            <li><label class="flex cursor-pointer items-center gap-3 border-b border-line px-3 py-2 last:border-b-0 hover:bg-hover">
                                <input type="checkbox" :value="m.id" x-model.number="form.guests"><x-avatar-js expr="m.name" :size="22" />
                                <span class="min-w-0 flex-1 truncate" x-text="m.name"></span><span class="text-[12px] text-fg-3" x-text="m.role"></span>
                            </label></li>
                        </template>
                    </ul>
                    <p x-show="!members.length" class="mt-1 rounded-md border border-line px-3 py-3 text-center text-fg-3">This project has no other members to invite.</p>
                    <label class="mt-3 flex items-center gap-2" :class="form.hadMeet && 'text-fg-3'"><input type="checkbox" x-model="form.meet" :disabled="form.hadMeet"><span x-text="form.hadMeet ? 'Has a Google Meet link' : 'Add a Google Meet link'"></span></label>
                    <label class="mt-3 flex flex-col gap-1 text-[12px] text-fg-3">Agenda (optional)<textarea class="input min-h-16 py-2 text-[13px] text-fg" x-model="form.agenda" maxlength="5000" placeholder="What to cover"></textarea></label>
                    <div class="sheet-foot mt-4 flex items-center gap-2">
                        <span class="min-w-0 flex-1 truncate text-[12px] text-fg-3" role="status" x-text="formError || 'Invites are sent from ' + google.email"></span>
                        <x-btn size="sm" @click="form = null">Cancel</x-btn>
                        <x-btn type="submit" variant="primary" size="sm" x-bind:disabled="!!formError || saving"><span x-text="saving ? 'Saving…' : form.id ? 'Save' : 'Schedule'"></span></x-btn>
                    </div>
                </form>
            </template>
        </section>
    </div>
</template>
