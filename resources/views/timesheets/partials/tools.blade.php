{{-- Show weekends, Search this view và "…" của My timesheet như Asana ("…": Timesheets settings với Prepopulate, Clear timesheet) --}}
@php $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover disabled:text-fg-3 disabled:hover:bg-transparent'; @endphp
<div class="flex items-center gap-1">
    <span class="flex items-center gap-1 border-r border-line pr-2 mr-1">@include('timesheets.partials.weekends')<span class="text-fg-3" title="Saturday and Sunday. The totals always count the whole week."><x-icon name="info" :size="14" /></span></span>
    <button type="button" x-show="!searching && !q" class="btn btn-quiet btn-icon" @click="searching = true; $nextTick(() => $refs.search.focus())" aria-label="Search this view" title="Search"><x-icon name="search" :size="16" /></button>
    <label x-show="searching || q" x-cloak class="flex h-8 w-56 items-center gap-1.5 rounded-md border border-line-strong px-2 focus-within:border-accent max-md:w-40">
        <x-icon name="search" :size="14" class="text-fg-3" />
        <input x-ref="search" type="search" x-model="q" placeholder="Search this view" aria-label="Search this view" class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0" @blur="searching = false" @keydown.escape="q = ''; $el.blur()">
    </label>
    <x-popover panel-class="w-64 p-1" align="right">
        <x-slot:trigger><button type="button" class="btn btn-quiet btn-icon" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More options" title="More options"><x-icon name="ellipsis" :size="16" /></button></x-slot:trigger>
        <div role="menu" class="flex flex-col">
            <template x-if="own">
                <div class="flex flex-col">
                    <button type="button" role="menuitem" class="{{ $item }}" @click="close(); settingsOpen = true"><x-icon name="settings" :size="14" />Timesheets settings</button>
                    <button type="button" role="menuitem" class="{{ $item }}" :disabled="!editable || busy" @click="close(); bulk('clear')" title="Remove every row without time logged"><x-icon name="trash-2" :size="14" />Clear timesheet</button>
                </div>
            </template>
        </div>
    </x-popover>
</div>
{{-- Timesheets settings --}}
<template x-if="settingsOpen">
    <div class="fixed inset-0 z-[55] grid place-items-center bg-black/60 p-4" @mousedown.self="settingsOpen = false" @keydown.escape.window.stop="settingsOpen = false">
        <section role="dialog" aria-modal="true" aria-labelledby="ts-settings" class="panel-slide w-[480px] max-w-full rounded-xl border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
            <div class="flex items-center border-b border-line px-6 py-4">
                <h2 id="ts-settings" class="text-[18px] font-semibold">Timesheets settings</h2>
                <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="settingsOpen = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
            </div>
            <div class="px-6 py-5 text-[13px]">
                <h3 class="font-semibold">Prepopulate</h3>
                <label class="mt-3 flex cursor-pointer items-start gap-3">
                    <input type="checkbox" role="switch" class="switch mt-0.5" :checked="data?.prepopulate" :disabled="busy" @change="setPrepopulate($event.target.checked)">
                    <span>Auto-add tasks assigned to me that are due each week<span class="mt-0.5 block text-fg-3">Tasks you removed from a week stay removed.</span></span>
                </label>
            </div>
        </section>
    </div>
</template>
