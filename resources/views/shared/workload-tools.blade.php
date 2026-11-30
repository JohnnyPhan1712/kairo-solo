{{-- Nút riêng của Workload trên thanh công cụ (BR04.11), theo thứ tự của Asana: No date, zoom | Filter (chung) | Sort, Compare, số đo, Cost --}}
@php
    $wlItem = 'flex h-8 w-full items-center gap-2 rounded-md px-2 text-left text-[13px] hover:bg-hover';
@endphp
<div class="flex items-center gap-1">
    @unless ($after ?? false)
        <button type="button" class="qa-btn" :data-set="wlTray ? '' : null" @click="wlTray = !wlTray" :aria-expanded="wlTray" aria-controls="wl-tray"><span class="num" x-text="'No date (' + wlNoDate.length + ')'"></span></button>
        <x-popover panel-class="w-56 p-1" align="right">
            <x-slot:trigger>
                <button type="button" class="qa-btn" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Zoom: ' + wlZooms[wlOpts.zoom]"><x-icon name="zoom-in" :size="15" /><span x-text="wlZooms[wlOpts.zoom]"></span></button>
            </x-slot:trigger>
            <p class="px-2 py-1 text-[12px] text-fg-3">See capacity over time</p>
            <ul role="menu" aria-label="Zoom">
                <template x-for="(label, z) in wlZooms" :key="z">
                    <li><button type="button" role="menuitemradio" :aria-checked="wlOpts.zoom === z" class="{{ $wlItem }}" @click="wlZoom(z); close()"><span x-text="label"></span><span x-show="wlOpts.zoom === z" class="ml-auto text-accent"><x-icon name="check" :size="14" /></span></button></li>
                </template>
            </ul>
        </x-popover>
    @else
        <x-popover panel-class="w-44 p-1" align="right">
            <x-slot:trigger>
                <button type="button" class="qa-btn" :data-set="wlOpts.sort ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="arrow-up-down" :size="15" /><span x-text="wlOpts.sort ? 'Sort: Name' : 'Sort'"></span></button>
            </x-slot:trigger>
            <ul role="menu" aria-label="Sort people">
                @foreach (['' => 'Project order', 'name' => 'Name'] as $k => $l)
                    <li><button type="button" role="menuitemradio" :aria-checked="wlOpts.sort === '{{ $k }}'" class="{{ $wlItem }}" @click="setWl({ sort: '{{ $k }}' || null }); close()">{{ $l }}<span x-show="wlOpts.sort === '{{ $k }}'" class="ml-auto text-accent"><x-icon name="check" :size="14" /></span></button></li>
                @endforeach
            </ul>
        </x-popover>
        <template x-if="project.timeTracking && wlOpts.effort === 'estimate'">
            <x-popover panel-class="w-60 p-1" align="right">
                <x-slot:trigger>
                    <button type="button" class="qa-btn" :data-set="wlOpts.compare ? '' : null" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="refresh-cw" :size="15" />Compare</button>
                </x-slot:trigger>
                <p class="px-2 py-1 text-[12px] text-fg-3">Compare estimated time with</p>
                <ul role="menu" aria-label="Compare">
                    @foreach (['false' => ['None', ''], 'true' => ['Actual time', 'Hours logged on tasks']] as $k => [$l, $hint])
                        <li><button type="button" role="menuitemradio" :aria-checked="wlOpts.compare === {{ $k }}" class="{{ $wlItem }} !h-auto min-h-8 py-1" @click="setWl({ compare: {{ $k }} }); close()"><span><span class="block">{{ $l }}</span>@if ($hint)<span class="block text-[12px] text-fg-3">{{ $hint }}</span>@endif</span><span x-show="wlOpts.compare === {{ $k }}" class="ml-auto text-accent"><x-icon name="check" :size="14" /></span></button></li>
                    @endforeach
                </ul>
            </x-popover>
        </template>
        <x-popover panel-class="w-48 p-1" align="right">
            <x-slot:trigger>
                <button type="button" class="qa-btn" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" :aria-label="'Effort: ' + wlEfforts[wlOpts.effort]">
                    <span x-show="wlOpts.effort === 'estimate'"><x-icon name="hourglass" :size="15" /></span><span x-show="wlOpts.effort === 'count'"><x-icon name="circle-check" :size="15" /></span><span x-show="wlOpts.effort === 'actual'"><x-icon name="clock" :size="15" /></span>
                    <span x-text="wlEfforts[wlOpts.effort]"></span></button>
            </x-slot:trigger>
            <ul role="menu" aria-label="Effort">
                <template x-for="(label, k) in wlEfforts" :key="k">
                    <li><button type="button" role="menuitemradio" :aria-checked="wlOpts.effort === k" class="{{ $wlItem }}" @click="setWl({ effort: k }); close()"><span x-text="label"></span><span x-show="wlOpts.effort === k" class="ml-auto text-accent"><x-icon name="check" :size="14" /></span></button></li>
                </template>
            </ul>
        </x-popover>
        <template x-if="wlData?.currency && wlOpts.effort !== 'count'">
            <label class="flex h-8 cursor-pointer items-center gap-2 px-2 text-[13px] text-fg-2"><input type="checkbox" role="switch" class="switch" :checked="wlOpts.cost" @change="setWl({ cost: $event.target.checked })">Cost</label>
        </template>
    @endunless
</div>
