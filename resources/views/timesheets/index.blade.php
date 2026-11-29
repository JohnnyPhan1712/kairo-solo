@php
    // Timesheets (UC70, BR108): lưới giờ một tuần, dữ liệu từ GET /timesheets/{week}; modules/timesheet.js.
    $name = 'sticky left-0 z-10 w-64 min-w-64 max-md:w-36 max-md:min-w-36 pl-6 pr-3 max-md:pl-4 text-left';
    $day = 'w-24 min-w-20 px-1 text-center';
    $sum = 'w-24 min-w-20 pr-6 pl-2 text-right whitespace-nowrap num';
    $field = 'h-8 w-full rounded-md border border-line bg-transparent px-1 text-center text-[13px] num hover:border-line-strong focus:border-accent focus:bg-panel focus:outline-none';
@endphp
<x-app-shell title="Timesheets" active="timesheets">
    <div class="w-full pb-24" x-data="timesheet(@js($config))">
        <x-page-head title="Timesheets" class="border-b border-line" />
        <div class="flex flex-wrap items-center gap-2 px-6 py-3 max-md:px-4" role="toolbar" aria-label="Week and person">
            <div class="flex items-center">
                <button type="button" class="btn btn-quiet btn-icon" @click="step(-1)" aria-label="Previous week" title="Previous week"><x-icon name="chevron-left" :size="16" /></button>
                <button type="button" class="btn btn-quiet btn-icon" @click="step(1)" aria-label="Next week" title="Next week"><x-icon name="chevron-right" :size="16" /></button>
            </div>
            <x-btn size="sm" @click="go(now)" ::disabled="week === now">This week</x-btn>
            <h2 class="text-[15px] font-semibold num" aria-live="polite" x-text="label"></h2>
            <label x-show="people.length" x-cloak class="ml-2 flex items-center gap-2 text-[13px] text-fg-3 max-md:ml-0"><span class="sr-only">Person</span>
                <select class="input h-8 max-w-56" @change="go(week, +$event.target.value)">
                    <option value="{{ $config['me'] }}" :selected="own">My timesheet</option>
                    <template x-for="p in people" :key="p.id"><option :value="p.id" :selected="p.id === user" x-text="p.name"></option></template>
                </select>
            </label>
            <div x-show="data" x-cloak class="ml-auto flex items-center gap-3 text-[13px] max-md:ml-0">
                <span x-show="data?.submitted_at" class="badge badge-accent"><x-icon name="circle-check" :size="12" />Submitted</span>
                <span x-show="data?.submitted_at" class="text-fg-3 num" x-text="submittedOn"></span>
                <span x-show="!data?.submitted_at" class="badge" x-text="own ? 'Draft' : 'Not submitted'"></span>
                <x-btn variant="primary" x-show="own && !data?.submitted_at && week <= now" ::disabled="busy" @click="submit('POST')">Submit</x-btn>
                <x-btn x-show="own && data?.submitted_at" ::disabled="busy" @click="submit('DELETE')">Recall</x-btn>
            </div>
        </div>

        <p x-show="own && data?.submitted_at" x-cloak class="mx-6 mb-3 flex items-center gap-1.5 text-[13px] text-fg-2 max-md:mx-4"><x-icon name="lock" :size="14" class="text-fg-3" />This week is locked. Recall it to change your time.</p>
        <p x-show="!own && data" x-cloak class="mx-6 mb-3 flex items-center gap-1.5 text-[13px] text-fg-2 max-md:mx-4"><x-icon name="info" :size="14" class="text-fg-3" />Only the time on projects you own.</p>
        <p x-show="error" x-cloak role="alert" class="px-6 py-8 text-[13px]"><span x-text="error"></span> <button type="button" class="text-accent-text hover:underline" @click="load()">Try again</button></p>
        <p x-show="!data && !error" class="px-6 py-8 text-[13px] text-fg-3" aria-busy="true">Loading…</p>

        <template x-if="sheet && !sheet.projects.length">
            <div><x-empty icon="clock" title="No time this week"><span x-show="own && {{ count($config['projects']) ? 'true' : 'false' }}" class="text-[13px] text-fg-3">Your tasks planned or due this week appear here. Use Add task for any other.</span></x-empty></div>
        </template>
        <template x-if="sheet && sheet.projects.length">
            <div class="overflow-x-auto border-y border-line" tabindex="0" role="region" aria-label="Time by task and day">
                <table class="w-full border-separate border-spacing-0 text-[13px]">
                    <thead class="text-[12px] text-fg-3">
                        <tr>
                            <th scope="col" class="{{ $name }} h-12 bg-bg font-semibold">Task</th>
                            <template x-for="d in sheet.days" :key="d.day">
                                <th scope="col" class="{{ $day }} h-12 font-semibold" :class="d.today && 'text-accent-text'" :aria-current="d.today ? 'date' : null"><span class="block" x-text="d.name"></span><span class="block font-normal num" x-text="d.date"></span></th>
                            </template>
                            <th scope="col" class="{{ $sum }} h-12 font-semibold">Total</th>
                        </tr>
                    </thead>
                    <template x-for="p in sheet.projects" :key="p.key">
                        <tbody>
                            <tr>
                                <th scope="rowgroup" class="{{ $name }} h-9 border-t border-line bg-panel font-semibold"><span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-[3px]" :style="{ background: p.route ? 'var(--r' + p.route + ')' : 'var(--line-strong)' }"></span><span class="truncate" x-text="p.name" :title="p.name"></span></span></th>
                                <td colspan="7" class="border-t border-line bg-panel"></td>
                                <td class="{{ $sum }} border-t border-line bg-panel font-semibold" x-text="fmt(p.total) || '–'"></td>
                            </tr>
                            <template x-for="r in p.rows" :key="r.key">
                                <tr>
                                    <th scope="row" class="{{ $name }} h-11 border-t border-line bg-bg font-normal">
                                        <a x-show="r.url" :href="r.url" class="block truncate hover:underline underline-offset-2" :class="r.done && 'text-fg-3'" x-text="r.title" :title="r.title"></a>
                                        <span x-show="!r.url" class="block truncate text-fg-3" x-text="r.title" :title="r.title"></span>
                                    </th>
                                    <template x-for="(c, i) in r.cells" :key="c.day">
                                        <td class="{{ $day }} h-11 border-t border-line">
                                            <template x-if="c.edit">
                                                <input type="text" class="{{ $field }}" autocomplete="off" :data-cell="r.task + '-' + c.day" :aria-label="r.title + ', ' + sheet.days[i].name + ' ' + sheet.days[i].date" placeholder="–"
                                                       x-effect="paint($el, fmt(c.minutes))" @change="save($el, r, c.day, c.entries[0])" @keydown.enter="$el.blur()">
                                            </template>
                                            <template x-if="c.many">
                                                <x-popover panel-class="w-56 p-3" align="right">
                                                    <x-slot:trigger>
                                                        <button type="button" class="{{ $field }}" aria-haspopup="dialog" :aria-expanded="open" @click="toggle()"><span x-text="fmt(c.minutes)"></span><span class="sr-only" x-text="', ' + c.entries.length + ' entries, ' + r.title + ', ' + sheet.days[i].name + ' ' + sheet.days[i].date"></span></button>
                                                    </x-slot:trigger>
                                                    <div role="dialog" aria-label="Time entries" class="text-left">
                                                        <p class="mb-2 text-[12px] font-semibold text-fg-3" x-text="c.entries.length + ' entries, ' + sheet.days[i].date"></p>
                                                        <ul class="flex flex-col gap-2">
                                                            <template x-for="(e, n) in c.entries" :key="e.id">
                                                                <li><input type="text" class="input h-8 w-full num" autocomplete="off" :disabled="!e.can_update" :aria-label="'Entry ' + (n + 1)"
                                                                           x-effect="paint($el, fmt(e.minutes))" @change="save($el, r, c.day, e)" @keydown.enter="$el.blur()"></li>
                                                            </template>
                                                        </ul>
                                                        <p class="mt-2 text-[12px] text-fg-3" x-show="c.entries.some((e) => e.can_update)">Clear a time to delete it.</p>
                                                    </div>
                                                </x-popover>
                                            </template>
                                            <span x-show="!c.edit && !c.many" class="num" :class="c.minutes ? '' : 'text-fg-3'" x-text="fmt(c.minutes)"></span>
                                        </td>
                                    </template>
                                    <td class="{{ $sum }} h-11 border-t border-line" x-text="fmt(r.total) || '–'"></td>
                                </tr>
                            </template>
                        </tbody>
                    </template>
                    <tfoot class="font-semibold">
                        <tr>
                            <th scope="row" class="{{ $name }} h-11 border-t border-line-strong bg-bg">Total</th>
                            <template x-for="d in sheet.days" :key="d.day"><td class="{{ $day }} h-11 border-t border-line-strong num" x-text="fmt(d.total) || '–'"></td></template>
                            <td class="{{ $sum }} h-11 border-t border-line-strong" x-text="fmt(sheet.total) || '–'"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </template>

        @if ($config['projects'])
            <div x-show="own && data && !data.submitted_at && week <= now" x-cloak class="px-6 py-3 max-md:px-4">
                <x-popover panel-class="w-80 max-w-[calc(100vw-1rem)] p-2">
                    <x-slot:trigger><x-btn variant="quiet" icon="plus" aria-haspopup="dialog" ::aria-expanded="open" @click="toggle(); open && (q = '', find(), $nextTick(() => $refs.find.focus()))">Add task</x-btn></x-slot:trigger>
                    <div role="dialog" aria-label="Add a task to this week">
                        <input x-ref="find" type="search" class="input h-8 w-full" placeholder="Find a task" aria-label="Find a task" x-model="q" @input.debounce.250ms="find()">
                        <ul class="mt-1 max-h-64 overflow-y-auto" aria-label="Tasks">
                            <template x-for="t in found || []" :key="t.id">
                                <li><button type="button" class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-[13px] hover:bg-hover" @click="close(); add(t)">
                                    <span class="min-w-0 flex-1 truncate" x-text="t.title"></span><span class="max-w-28 shrink-0 truncate text-[12px] text-fg-3" x-text="t.place"></span></button></li>
                            </template>
                        </ul>
                        <p x-show="found && !found.length" class="px-2 py-3 text-[13px] text-fg-3">No tasks on projects with time tracking.</p>
                    </div>
                </x-popover>
            </div>
        @endif
    </div>
</x-app-shell>
