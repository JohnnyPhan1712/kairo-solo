{{-- Đợt 23, menu "..." của một Page như Asana. $p: biểu thức Alpine của page; $head: ở đầu page đang mở (có Width
     options, Version history, Export as Markdown, Remove tab), không thì ở thẻ Documents. Nằm trong taskView. --}}
@php
    $head ??= false;
    $hover ??= '';
    $card ??= false;
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $sep = '<div class="my-1 border-t border-line" role="separator"></div>';
@endphp
<x-popover align="right" panel-class="w-56 p-1">
    <x-slot:trigger>
        <button type="button" class="btn btn-quiet btn-icon btn-sm {{ !$head ? 'transition-opacity' : '' }} {{ $card ? 'bg-panel/90' : '' }}"
                @if ($hover) :class="open ? 'opacity-100' : 'opacity-0 {{ $hover }} focus-visible:opacity-100 pointer-coarse:opacity-100'" @endif
                @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions for this page" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
    </x-slot:trigger>
    {{-- mv: menu con Move to (2026-11-21), mở sang trái nếu đủ chỗ, không thì sang phải --}}
    <div x-data="{ get ed() { return $store.tasks.canDoc({{ $p }}.scope === 'my' ? '' : {{ $p }}.scope) }, sure: false, sub: false, mv: false, toLeft: true, openMv(v) { this.toLeft = this.$el.getBoundingClientRect().left > 240; this.mv = v } }"
         x-effect="!open && (sure = false, sub = false, mv = false)" role="menu" aria-label="Page actions" @keydown.escape="sure = false" @mouseleave="mv = false">
        <div x-show="!sure">
            <button type="button" role="menuitem" x-show="ed" class="{{ $row }}" @mouseenter="mv = false" @click="close(); openPageDlg('attach', {{ $p }})"><x-icon name="paperclip" :size="15" class="text-fg-3" />Attach to</button>
            <button type="button" role="menuitem" x-show="ed" class="{{ $row }}" @mouseenter="mv = false" @click="close(); openPageDlg('dup', {{ $p }})"><x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate page</button>
            <button type="button" role="menuitem" class="{{ $row }}" @mouseenter="mv = false" @click="close(); copyPageLink({{ $p }})"><x-icon name="link" :size="15" class="text-fg-3" />Copy link</button>
            <div x-show="ed && pageMoveTargets({{ $p }}).length" class="relative" @mouseenter="openMv(true)">
                <button type="button" role="menuitem" class="{{ $row }}" @click="openMv(!mv)" :aria-expanded="mv" aria-haspopup="menu"><x-icon name="folder-input" :size="15" class="text-fg-3" />Move to<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                <div x-show="mv" x-cloak x-fit-sub class="absolute top-0 max-h-72 w-56 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)] max-md:left-0 max-md:right-auto max-md:top-full max-md:mt-1 max-md:ml-0 max-md:mr-0" :class="toLeft ? 'md:right-full md:mr-1' : 'md:left-full md:ml-1'" role="menu" aria-label="Move to">
                    <template x-for="t in pageMoveTargets({{ $p }})" :key="t.to">
                        <button type="button" role="menuitem" class="{{ $row }}" @click="close(); movePage({{ $p }}, t.to)">
                            <template x-if="t.route"><span class="dot-route ml-0.5 mr-0.5 shrink-0" :data-route="t.route"></span></template>
                            <template x-if="!t.route"><x-icon name="lock" :size="15" class="text-fg-3" /></template>
                            <span class="truncate" x-text="t.name"></span>
                        </button>
                    </template>
                </div>
            </div>
            @if ($head)
                <div x-show="ed" class="relative" @mouseenter="sub = true; mv = false" @mouseleave="sub = false">
                    <button type="button" role="menuitem" class="{{ $row }}" @click="sub = !sub" :aria-expanded="sub" aria-haspopup="menu"><x-icon name="move-horizontal" :size="15" class="text-fg-3" />Width options<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                    <div x-show="sub" x-cloak x-fit-sub class="absolute right-full top-0 mr-1 w-40 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]" role="menu" aria-label="Width options">
                        @foreach ([false => 'Narrow view', true => 'Wide view'] as $wide => $label)
                            <button type="button" role="menuitemradio" :aria-checked="!!{{ $p }}.wide === {{ $wide ? 'true' : 'false' }}" class="{{ $row }}" @click="{{ $p }}.wide = {{ $wide ? 'true' : 'false' }}; close()">
                                <x-icon name="check" :size="14" class="text-fg-2" x-bind:class="!!{{ $p }}.wide !== {{ $wide ? 'true' : 'false' }} && 'invisible'" />{{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
                {!! $sep !!}
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); $store.pageHistory.show({{ $p }}, { canEdit: ed, flush: async () => { typeof flushDirty === 'function' && flushDirty(); await window.taskSync?.flushPage({{ $p }}); }, onRestored: (fresh) => window.taskSync?.adoptPage({{ $p }}, fresh) })"><x-icon name="history" :size="15" class="text-fg-3" />Version history</button>
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exportMarkdown()"><x-icon name="file-down" :size="15" class="text-fg-3" />Export as Markdown</button>
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exportPdf()"><x-icon name="printer" :size="15" class="text-fg-3" />Export as PDF</button>
            @endif
            {!! $sep !!}
            @if ($head)
                <button type="button" role="menuitem" x-show="type === 'page' && ed" class="{{ $row }}" @click="close(); removeView(active)"><x-icon name="x" :size="15" class="text-fg-3" />Remove tab</button>
                <button type="button" role="menuitem" x-show="type === 'documents' && (ed || pinnedTab({{ $p }}))" class="{{ $row }}" @click="close(); pinPage({{ $p }})"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab({{ $p }}) ? 'Go to tab' : 'Pin to tab'"></span></button>
            @else
                <button type="button" role="menuitem" x-show="ed || pinnedTab({{ $p }})" class="{{ $row }}" @click="close(); pinPage({{ $p }})"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab({{ $p }}) ? 'Go to tab' : 'Pin to tab'"></span></button>
            @endif
            <button type="button" role="menuitem" x-show="ed" class="{{ $row }} text-danger" @click="sure = true; $nextTick(() => $refs.cancelDel?.focus())"><x-icon name="trash-2" :size="15" />Delete page</button>
        </div>
        <div x-show="sure" x-cloak class="flex flex-col gap-2 p-2 text-[13px]">
            <p class="text-fg-2" x-text="'Delete this page' + ({ 0: '?', 1: ' and the file in it?' }[$store.tasks.pageFiles({{ $p }}).length] || ' and the ' + $store.tasks.pageFiles({{ $p }}).length + ' files in it?') + ' Its tab goes too.'"></p>
            <div class="flex justify-end gap-2"><x-btn size="sm" x-ref="cancelDel" @click="sure = false">Cancel</x-btn><x-btn size="sm" variant="danger" @click="close(); deletePage({{ $p }})">Delete</x-btn></div>
        </div>
    </div>
</x-popover>
