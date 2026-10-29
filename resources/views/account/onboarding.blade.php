{{-- Hướng dẫn lần đầu (UC36, FR36, BR40): GET /onboarding. Chép từ mockup/onboarding; logic "onboarding" ở
     modules/account.js. Hiện ở lần đăng nhập đầu (onboarded_at rỗng, Schedule chuyển tới đây) và sau khi người mới vào dự
     án qua lời mời (UC39 5a); "Getting started" ở menu tài khoản mở lại. Bước đã có dữ liệu được đánh dấu xong. --}}
<x-app-shell title="Getting started" active="schedule">
    <div class="relative flex min-h-full items-start justify-center px-4 pt-[6vh] pb-24"
         x-data="onboarding(@js(['next' => $next, 'days' => $days, 'start' => $start, 'end' => $end, 'done' => $done, 'waiting' => $waiting]))">

        <section role="dialog" aria-modal="true" aria-labelledby="onb-title"
                 class="relative w-[560px] max-w-full rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_oklch(0_0_0/0.8)]">
            <header class="flex items-center gap-3 border-b border-line px-5 py-3.5">
                <h2 id="onb-title" class="text-[15px] font-semibold">Get Kairo ready</h2>
                <span class="text-[12px] text-fg-3 num" x-text="step + '/3'" aria-live="polite"></span>
                <div class="flex flex-1 gap-1" aria-hidden="true">
                    <template x-for="n in 3" :key="n"><span class="h-1 flex-1 rounded-full" :class="done.includes(n) ? 'bg-ok' : n === step ? 'bg-accent' : 'bg-raised'"></span></template>
                </div>
                <button type="button" class="btn btn-quiet btn-sm" @click="finish()">Skip all</button>
            </header>

            {{-- 1. Working hours, like Profile (UC03) --}}
            <div x-show="step === 1" x-transition:enter.duration.150ms class="flex flex-col gap-4 px-5 py-4">
                <div><p class="font-semibold">When do you usually work or study?</p>
                    <p class="mt-0.5 text-[13px] text-fg-3">Schedule only finds free time inside these hours, and notifications wait for them. Change it later in Profile.</p></div>
                <div class="inline-flex self-start overflow-hidden rounded-md border border-line" role="group" aria-label="Days you work">
                    <template x-for="d in days" :key="d.d">
                        <button type="button" class="h-9 border-r border-line px-3 text-[13px] font-semibold last:border-r-0" :aria-pressed="d.on" :class="d.on ? 'bg-accent-soft text-accent-text' : 'text-fg-3 hover:bg-hover'" @click="d.on = !d.on" x-text="d.n"></button>
                    </template>
                </div>
                <div class="flex items-center gap-3 text-[13px]">
                    <label class="sr-only" for="onb-s">Start</label><input id="onb-s" type="time" step="900" x-model="s" class="input num w-28">
                    <span class="text-fg-3">to</span>
                    <label class="sr-only" for="onb-e">End</label><input id="onb-e" type="time" step="900" x-model="e" class="input num w-28">
                    <span class="text-fg-3">each working day</span>
                </div>
                <p x-show="hoursErr" x-cloak class="flex items-center gap-1.5 text-[12px] text-danger"><x-icon name="circle-alert" :size="14" /><span x-text="hoursErr"></span></p>
            </div>

            {{-- 2. A calendar link (.ics), like Calendar sources (UC25, UC26) --}}
            <div x-show="step === 2" x-cloak x-transition:enter.duration.150ms class="flex flex-col gap-3 px-5 py-4">
                <div><p class="font-semibold">Bring in your class timetable</p>
                    <p class="mt-0.5 text-[13px] text-fg-3">Its events show as busy time, so nothing gets planned over a class.</p></div>
                <template x-if="!synced">
                    <form class="flex flex-col gap-3" @submit.prevent="addSource()">
                        <div class="flex flex-col gap-1.5"><label for="onb-url" class="text-[13px] font-semibold text-fg-2">Link (.ics)</label>
                            <input id="onb-url" x-model="url" type="url" class="input" placeholder="https://courses.example.edu/calendar/export_execute.php?…" :aria-invalid="srcErr ? 'true' : null" aria-describedby="onb-src-err" @input="srcErr = ''"></div>
                        <div class="flex flex-col gap-1.5"><label for="onb-name" class="text-[13px] font-semibold text-fg-2">Name</label><input id="onb-name" x-model="srcName" class="input"></div>
                        <details class="text-[12px] text-fg-3"><summary class="cursor-pointer hover:text-fg-2">Where do I find the Moodle link?</summary>
                            <p class="mt-1.5">In Moodle open Calendar › Import or export calendars › Export calendar, choose All courses and Recent and upcoming, then Get calendar URL and copy it.</p></details>
                        <div id="onb-src-err" aria-live="polite"><div x-show="srcErr" x-cloak class="flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]"><x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span x-text="srcErr"></span></div></div>
                        <button type="submit" class="btn btn-primary self-start" :disabled="syncing || !url.trim()" x-text="syncing ? 'Loading events…' : 'Add calendar'"></button>
                    </form>
                </template>
                <template x-if="synced">
                    <p class="hist-new flex items-center gap-2 rounded-md border border-line bg-raised p-3 text-[13px]"><x-icon name="circle-check" :size="16" class="text-ok" /><span><span class="font-semibold" x-text="srcName"></span> added from <span x-text="synced.host"></span>: <span class="num" x-text="synced.n"></span> events from last week to 90 days ahead.</span></p>
                </template>
            </div>

            {{-- 3. The first task into the grid, like Schedule (UC23); no sample tasks are made --}}
            <div x-show="step === 3" x-cloak x-transition:enter.duration.150ms class="flex flex-col gap-3 px-5 py-4">
                <div><p class="font-semibold">Plan your first task</p>
                    <p class="mt-0.5 text-[13px] text-fg-3">A task gets a block of time in your Schedule. Kairo puts it in the first free hour; drag it elsewhere later.</p></div>
                <template x-if="!placed">
                    <div class="flex flex-col gap-2">
                        <template x-for="t in waiting" :key="t.id">
                            <div class="flex items-center gap-3 rounded-md border border-line px-3 py-2 text-[13px]">
                                <span class="min-w-0 flex-1"><span class="block truncate font-medium" x-text="t.title"></span><span class="text-[12px] text-fg-3" x-text="t.due"></span></span>
                                <button type="button" class="btn btn-sm" :disabled="!!booking" @click="place(t)" x-text="booking === t.id ? 'Finding a slot…' : 'Put in first free slot'"></button>
                            </div>
                        </template>
                        <form x-show="!waiting.length" class="flex gap-2" @submit.prevent="addAndPlace()">
                            <label class="sr-only" for="onb-task">Task name</label>
                            <input id="onb-task" x-model="newTitle" class="input flex-1" placeholder="What do you need to do? e.g. Revise for the midterm" autocomplete="off">
                            <button type="submit" class="btn btn-primary" :disabled="!newTitle.trim() || !!booking" x-text="booking ? 'Finding a slot…' : 'Add and plan'"></button>
                        </form>
                        <p x-show="!waiting.length" class="text-[12px] text-fg-3">You have no tasks yet. Name one and it goes to My tasks and into your Schedule.</p>
                    </div>
                </template>
                <p x-show="slotErr" x-cloak role="alert" class="flex items-start gap-2 rounded-md border border-[color-mix(in_oklch,var(--warn)_40%,var(--line))] bg-[color-mix(in_oklch,var(--warn)_8%,var(--panel))] p-3 text-[13px]"><x-icon name="triangle-alert" :size="15" class="mt-0.5 text-warn" /><span x-text="slotErr"></span></p>
                <template x-if="placed">
                    <p class="hist-new flex items-center gap-2 rounded-md border border-line bg-raised p-3 text-[13px]"><x-icon name="calendar-clock" :size="16" class="text-ok" /><span><span class="font-semibold" x-text="placed.title"></span> is planned for <span class="num" x-text="placed.when"></span>.</span></p>
                </template>
            </div>

            <p x-show="done.includes(step)" x-cloak class="mx-5 mb-3 flex items-center gap-2 rounded-md bg-raised px-3 py-2 text-[12px] text-fg-2"><x-icon name="check" :size="14" class="text-ok" /><span x-text="step === 1 ? 'Your working hours are already saved. Change them here, or go on.' : step === 2 ? 'You already have a calendar source. Add another, or go on.' : 'You already have a block in Schedule.'"></span></p>
            <footer class="flex items-center gap-2 border-t border-line px-5 py-3">
                <button type="button" class="btn btn-quiet" x-show="step > 1" @click="step--"><x-icon name="chevron-left" :size="15" />Back</button>
                <button type="button" class="btn btn-quiet ml-auto" @click="next(false)" x-show="!(step === 2 && synced) && !(step === 3 && placed)">Skip</button>
                <button type="button" class="btn btn-primary" :class="!(step === 2 && synced) && !(step === 3 && placed) ? '' : 'ml-auto'"
                        x-show="step === 1 || (step === 2 && synced) || (step === 3 && placed)" :disabled="step === 1 && (!!hoursErr || hoursSaving)"
                        @click="step === 1 ? saveHours() : next(true)" x-text="step === 1 ? 'Save hours' : step === 2 ? 'Continue' : 'Go to Schedule'"></button>
            </footer>
        </section>
    </div>
</x-app-shell>
