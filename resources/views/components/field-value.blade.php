@props(['field' => 'f', 'task' => 't', 'variant' => 'cell'])
{{-- Shows and edits one field value of a task. Values live in task.values, keyed by field id (field_values, plan D1).
     `field` and `task` are Alpine expressions; variant cell = a List cell, panel = a row of the task details. --}}
@php
    $f = $field;
    $v = "{$task}.values[{$field}.id]";
    $cell = $variant === 'cell';
    $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    // panel: no border like Asana's field table, "—" when empty, the box only shows on hover and focus
    $trig = $cell ? 'group/cell flex h-8 w-full min-w-0 items-center gap-1 overflow-hidden rounded px-1.5 text-left hover:bg-hover' : 'flex min-h-8 w-full min-w-0 flex-wrap items-center gap-1 rounded-md px-1.5 py-1 text-left hover:bg-hover';
    // a List cell (like Asana): its icon only shows while that cell is hovered or focused, not the whole row
    $empty = $cell ? 'text-fg-3 opacity-0 group-hover/cell:opacity-100 group-focus-visible/cell:opacity-100' : 'text-fg-3';
    $input = 'h-8 w-full min-w-0 rounded border-0 bg-transparent px-1.5 text-[13px] hover:bg-hover focus:bg-bg focus:ring-1 focus:ring-accent' . ($cell ? '' : ' rounded-md placeholder:text-fg-3');
@endphp
<div class="w-full min-w-0">
    {{-- Đợt 20: Field access, chỉ xem giá trị kèm ổ khóa và lý do --}}
    <template x-if="$store.tasks.fieldLocked({{ $f }})">
        <div class="flex min-h-8 w-full min-w-0 items-center gap-1 overflow-hidden px-1.5" :title="$store.tasks.lockHint({{ $f }})">
            <template x-if="{{ $f }}.type.endsWith('select')">
                <span class="flex min-w-0 gap-1"><template x-for="o in $store.tasks.options({{ $f }}, [].concat({{ $v }} || []))" :key="o.id"><span class="opt" :data-route="o.color" x-text="o.name"></span></template></span>
            </template>
            <template x-if="{{ $f }}.type === 'people'">
                <span class="flex min-w-0 gap-1"><template x-for="o in $store.tasks.options({{ $f }}, [].concat({{ $v }} || []))" :key="o.id"><x-avatar-js expr="o.name" :size="22" /></template></span>
            </template>
            <span x-show="!{{ $f }}.type.endsWith('select') && {{ $f }}.type !== 'people'" class="truncate text-fg-2" :class="{{ $f }}.type === 'number' && 'num'" x-text="{{ $f }}.type === 'number' ? $store.tasks.fmtNum({{ $f }}, {{ $v }}) : {{ $v }} ?? ''"></span>
            <x-icon name="lock" :size="12" class="ml-auto shrink-0 text-fg-3" x-show="{{ $f }}.locked" />
            <span class="sr-only" x-text="$store.tasks.lockHint({{ $f }})"></span>
        </div>
    </template>
    <template x-if="!$store.tasks.fieldLocked({{ $f }}) && ({{ $f }}.type === 'single_select' || {{ $f }}.type === 'multi_select')">
        <x-popover class="w-full min-w-0" panel-class="w-60 p-1">
            <x-slot:trigger>
                <button type="button" class="{{ $trig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="{{ $f }}.name">
                    <template x-for="o in $store.tasks.options({{ $f }}, [].concat({{ $v }} || []))" :key="o.id"><span class="opt" :data-route="o.color" x-text="o.name"></span></template>
                    @if ($cell)
                        {{-- ⌄ at the right edge, also next to a value --}}
                        <x-icon name="chevron-down" :size="14" class="ml-auto shrink-0 {{ $empty }}" />
                    @else
                        <span x-show="!$store.tasks.options({{ $f }}, [].concat({{ $v }} || [])).length" class="{{ $empty }}">—</span>
                    @endif
                </button>
            </x-slot:trigger>
            {{-- Enter (or Create) makes the option and picks it; only for who may edit the field --}}
            <div x-data="{ q: '', get text() { return this.q.trim() }, get low() { return this.text.toLowerCase() },
                           add() { if (!this.text) return; $store.tasks.addOptionTo({{ $task }}, {{ $f }}, this.text); this.q = ''; if ({{ $f }}.type === 'single_select') close() } }"
                 x-effect="open ? $nextTick(() => $refs.add?.focus()) : (q = '')">
            <input x-ref="add" x-show="$store.tasks.canAddOption({{ $f }})" x-model="q" class="input mb-1 h-8" placeholder="Add an option..." aria-label="Add an option" maxlength="100" autocomplete="off" @keydown.enter.prevent.stop="add()">
            <ul role="listbox" :aria-label="{{ $f }}.name" :aria-multiselectable="{{ $f }}.type === 'multi_select'">
                {{-- "—" = để trống như Asana (Section thì không được trống) --}}
                <li x-show="!{{ $f }}.system && !low"><button type="button" role="option" :aria-selected="![].concat({{ $v }} || []).length" class="{{ $item }}" aria-label="None"
                            @click="$store.tasks.setValue({{ $task }}, {{ $f }}, {{ $f }}.type === 'multi_select' ? [] : ''); close()">
                    <span class="px-1.5 text-fg-3">—</span><span class="ml-auto text-accent" x-show="![].concat({{ $v }} || []).length"><x-icon name="check" :size="14" /></span></button></li>
                <template x-for="o in {{ $f }}.options" :key="o.id">
                    <li x-show="o.name.toLowerCase().includes(low)"><button type="button" role="option" :aria-selected="[].concat({{ $v }} || []).includes(o.id)" class="{{ $item }}"
                                @click="{{ $f }}.type === 'multi_select' ? $store.tasks.toggleValue({{ $task }}, {{ $f }}, o.id) : ($store.tasks.setValue({{ $task }}, {{ $f }}, o.id), close())">
                        <span class="opt" :data-route="o.color" x-text="o.name"></span><span class="ml-auto text-accent" x-show="[].concat({{ $v }} || []).includes(o.id)"><x-icon name="check" :size="14" /></span></button></li>
                </template>
                <li x-show="text && !{{ $f }}.options.some((o) => o.name.toLowerCase() === low)"><button type="button" class="{{ $item }}" @click="add()"><x-icon name="plus" :size="14" class="shrink-0 text-fg-3" /><span class="truncate">Create “<span x-text="text"></span>”</span></button></li>
                <li x-show="!{{ $f }}.options.length && !$store.tasks.canAddOption({{ $f }})" class="px-2 py-1.5 text-[12px] text-fg-3">No options yet.</li>
            </ul>
            @if ($cell)
                {{-- Như Asana: đường kẻ rồi Edit options, mở hộp thoại Edit field như menu cột (ô List luôn nằm trong taskView) --}}
                <div class="mt-1 border-t border-line pt-1"><button type="button" class="{{ $item }}" @click="close(); openField({{ $f }})"><x-icon name="pencil" :size="14" class="text-fg-3" />Edit options</button></div>
            @endif
            </div>
        </x-popover>
    </template>

    {{-- People (2026-11-30, like Asana): avatars in a List cell, name chips in the panel; type to find, pick any number --}}
    <template x-if="!$store.tasks.fieldLocked({{ $f }}) && ({{ $f }}.type === 'people')">
        <x-popover class="w-full min-w-0" panel-class="w-64 p-1">
            <x-slot:trigger>
                <button type="button" class="{{ $trig }}" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" :aria-label="{{ $f }}.name + ': ' + ($store.tasks.options({{ $f }}, [].concat({{ $v }} || [])).map((o) => o.name).join(', ') || 'nobody')">
                    @if ($cell)
                        <template x-for="o in $store.tasks.options({{ $f }}, [].concat({{ $v }} || [])).slice(0, 4)" :key="o.id"><x-avatar-js expr="o.name" :size="22" /></template>
                        <span x-show="[].concat({{ $v }} || []).length > 4" class="num text-[12px] text-fg-3" x-text="'+' + ([].concat({{ $v }} || []).length - 4)"></span>
                        <x-icon name="user" :size="14" class="{{ $empty }}" x-show="![].concat({{ $v }} || []).length" />
                    @else
                        <template x-for="o in $store.tasks.options({{ $f }}, [].concat({{ $v }} || []))" :key="o.id"><span class="inline-flex h-6 max-w-full items-center gap-1.5 rounded-md bg-raised pl-1 pr-2 text-[13px]"><x-avatar-js expr="o.name" :size="18" /><span class="truncate" x-text="o.name"></span></span></template>
                        <span x-show="![].concat({{ $v }} || []).length" class="{{ $empty }}">—</span>
                    @endif
                </button>
            </x-slot:trigger>
            <div x-data="{ q: '', get found() { const on = [].concat({{ $v }} || []); const all = $store.tasks.pickList({{ $f }}); return [...$store.tasks.options({{ $f }}, on).filter((o) => !all.some((x) => x.id === o.id)), ...all].filter((o) => o.name.toLowerCase().includes(this.q.trim().toLowerCase())) } }"
                 x-effect="open ? $nextTick(() => $refs.find?.focus()) : (q = '')">
                <input x-ref="find" x-model="q" class="input mb-1 h-8" placeholder="Name..." aria-label="Find a person" maxlength="100" autocomplete="off" @keydown.enter.prevent.stop="found.length && q.trim() && ($store.tasks.toggleValue({{ $task }}, {{ $f }}, found[0].id), q = '')">
                <ul role="listbox" :aria-label="{{ $f }}.name" aria-multiselectable="true" class="max-h-64 overflow-auto">
                    <template x-for="o in found" :key="o.id">
                        <li><button type="button" role="option" :aria-selected="[].concat({{ $v }} || []).includes(o.id)" class="{{ $item }}" @click="$store.tasks.toggleValue({{ $task }}, {{ $f }}, o.id)">
                            <x-avatar-js expr="o.name" :size="20" /><span class="truncate" x-text="o.name"></span><span class="ml-auto text-accent" x-show="[].concat({{ $v }} || []).includes(o.id)"><x-icon name="check" :size="14" /></span></button></li>
                    </template>
                    <li x-show="!found.length" class="px-2 py-1.5 text-[12px] text-fg-3">No one by that name.</li>
                </ul>
            </div>
        </x-popover>
    </template>

    <template x-if="!$store.tasks.fieldLocked({{ $f }}) && ({{ $f }}.type === 'number')">
        {{-- Reads in the field's format (2026-11-30), edits as the plain number. Story points are never below 0 --}}
        <input inputmode="decimal" class="{{ $input }} num{{ $cell ? ' text-right' : '' }}" x-data="{ on: false }" :value="on ? {{ $v }} ?? '' : $store.tasks.fmtNum({{ $f }}, {{ $v }})" @focus="on = true" @blur="on = false"
               @change="$store.tasks.setNumber({{ $task }}, {{ $f }}, $event.target.value); $event.target.value = {{ $v }} ?? ''"
               :aria-label="{{ $f }}.name" placeholder="{{ $cell ? '' : '—' }}">
    </template>

    <template x-if="!$store.tasks.fieldLocked({{ $f }}) && ({{ $f }}.type === 'text')">
        <input class="{{ $input }}" :value="{{ $v }} ?? ''" @change="$store.tasks.setValue({{ $task }}, {{ $f }}, $event.target.value.trim())" :aria-label="{{ $f }}.name" placeholder="{{ $cell ? '' : '—' }}">
    </template>

    <template x-if="!$store.tasks.fieldLocked({{ $f }}) && ({{ $f }}.type === 'date')">
        <x-date-picker x-model="{{ $v }}" :time="false" placeholder="Date" class="w-full">
            <x-slot:trigger>
                <button type="button" class="{{ $trig }} num" @click="toggle()" :aria-expanded="open" aria-haspopup="dialog" :aria-label="{{ $f }}.name">
                    <span x-show="value" class="truncate" x-text="short"></span>
                    <span x-show="!value" class="{{ $empty }}">@if ($cell)<x-icon name="calendar" :size="14" />@else—@endif</span>
                </button>
            </x-slot:trigger>
        </x-date-picker>
    </template>
</div>
