{{-- Đợt 25: Set out of office như Asana (màu Kairo): nhiều khoảng First day – Last day, + Add date range, mục Past,
     cách mình hiện khi nghỉ, ô "Pause notifications while I'm away" (mặc định bật). Mở bằng sự kiện open-away
     (menu avatar, Settings › Profile). Dữ liệu: awayDialog trong modules/account.js. --}}
<div x-data="awayDialog" @open-away.window="show()">
    <template x-if="open">
        <div class="sheet-overlay fixed inset-0 z-[55] grid grid-cols-1 place-items-center bg-black/60 p-4" @mousedown.self="open = false" @keydown.escape.window.stop="open = false">
            <section role="dialog" aria-modal="true" aria-labelledby="away-title" class="sheet panel-slide flex w-[560px] max-w-full flex-col rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <div class="flex items-center border-b border-line px-6 py-4">
                    <h2 id="away-title" class="text-[18px] font-semibold">Set out of office</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="open = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="flex flex-col gap-3 px-6 py-5 text-[13px]">
                    <div class="grid grid-cols-[1fr_auto_1fr_2rem] items-center gap-x-2 border-b border-line pb-2 text-[12px] text-fg-3"><span>First day</span><span></span><span>Last day</span><span></span></div>
                    <template x-for="(r, i) in ranges" :key="i">
                        <div class="grid grid-cols-[1fr_auto_1fr_2rem] items-center gap-x-2">
                            <x-date-field x-model="r.start" label="'First day'" placeholder="First day" class="w-full" @change="!r.end && (r.end = r.start)" />
                            <span class="text-fg-3">–</span>
                            <x-date-field x-model="r.end" min="r.start" label="'Last day'" placeholder="Last day" class="w-full" />
                            <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="ranges.splice(i, 1)" aria-label="Remove this date range" title="Remove"><x-icon name="trash-2" :size="15" /></button>
                        </div>
                    </template>
                    <button type="button" class="btn btn-quiet btn-sm self-start" @click="add()"><x-icon name="plus" :size="14" />Add date range</button>
                    <div x-show="past.length">
                        <button type="button" class="flex items-center gap-1 font-semibold" @click="showPast = !showPast" :aria-expanded="showPast"><x-icon name="chevron-right" :size="15" x-bind:class="showPast && 'rotate-90'" />Past</button>
                        <ul x-show="showPast" class="mt-2 flex flex-col gap-1 pl-5 text-fg-2">
                            <template x-for="(r, i) in past" :key="i"><li class="num" x-text="r.start + ' – ' + r.end"></li></template>
                        </ul>
                    </div>
                    <div class="mt-2 border-t border-line pt-4">
                        <p class="text-[12px] text-fg-3">How you’ll appear when you’re out of office</p>
                        <p class="mt-2 flex items-center gap-2"><span class="avatar relative inline-grid size-6 place-items-center rounded-full text-[10px] font-bold" :data-av="avIndex(me)" data-away x-text="me.split(' ').map((w) => w[0]).slice(0, 2).join('')"></span>
                            <span class="font-semibold" x-text="me"></span><x-icon name="bell-off" :size="14" class="text-fg-3" /><span class="text-fg-3">(away)</span></p>
                    </div>
                    <p x-show="err" class="text-danger" role="alert" x-text="err"></p>
                </div>
                <div class="flex items-center gap-3 border-t border-line px-6 py-4 text-[13px]">
                    <label class="flex items-center gap-2"><input type="checkbox" class="check" x-model="pause">Pause notifications while I’m away</label>
                    <button type="button" class="btn btn-quiet ml-auto" @click="open = false">Cancel</button>
                    <button type="button" class="btn btn-primary" :disabled="busy" @click="save()">Save</button>
                </div>
            </section>
        </div>
    </template>
</div>
