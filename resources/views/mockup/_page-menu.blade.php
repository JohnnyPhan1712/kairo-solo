{{-- Đợt 23, menu "..." của một Page như Asana. $p: biểu thức Alpine của page; $head: ở đầu page đang mở (có Width
     options, Version history, Export as Markdown, Remove tab), không thì ở thẻ Documents. Nằm trong taskView. --}}
@php
    $head ??= false;
    $row = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $sep = '<div class="my-1 border-t border-line" role="separator"></div>';
@endphp
<x-popover align="right" panel-class="w-56 p-1">
    <x-slot:trigger>
        <button type="button" class="btn btn-quiet btn-icon btn-sm" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More actions for this page" title="More actions"><x-icon name="ellipsis" :size="16" /></button>
    </x-slot:trigger>
    <div x-data="{ sure: false, sub: false }" role="menu" aria-label="Page actions" @keydown.escape="sure = false">
        <template x-if="!sure">
            <div>
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); openPageDlg('attach', {{ $p }})"><x-icon name="paperclip" :size="15" class="text-fg-3" />Attach to</button>
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); openPageDlg('dup', {{ $p }})"><x-icon name="copy-plus" :size="15" class="text-fg-3" />Duplicate page</button>
                <button type="button" role="menuitem" class="{{ $row }}" @click="close(); copyPageLink({{ $p }})"><x-icon name="link" :size="15" class="text-fg-3" />Copy link</button>
                @if ($head)
                    <div class="relative" @mouseenter="sub = true" @mouseleave="sub = false">
                        <button type="button" role="menuitem" class="{{ $row }}" @click="sub = !sub" :aria-expanded="sub" aria-haspopup="menu"><x-icon name="move-horizontal" :size="15" class="text-fg-3" />Width options<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button>
                        <div x-show="sub" x-cloak class="absolute right-full top-0 mr-1 w-40 rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_oklch(0_0_0/0.8)]" role="menu" aria-label="Width options">
                            @foreach ([false => 'Narrow view', true => 'Wide view'] as $wide => $label)
                                <button type="button" role="menuitemradio" :aria-checked="!!{{ $p }}.wide === {{ $wide ? 'true' : 'false' }}" class="{{ $row }}" @click="{{ $p }}.wide = {{ $wide ? 'true' : 'false' }}; close()">
                                    <x-icon name="check" :size="14" class="text-fg-2" x-bind:class="!!{{ $p }}.wide !== {{ $wide ? 'true' : 'false' }} && 'invisible'" />{{ $label }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                    {!! $sep !!}
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); $store.tasks.pageHist = true"><x-icon name="history" :size="15" class="text-fg-3" />Version history</button>
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); exportMarkdown()"><x-icon name="file-down" :size="15" class="text-fg-3" />Export as Markdown</button>
                @endif
                {!! $sep !!}
                @if ($head)
                    <button type="button" role="menuitem" x-show="type === 'page'" class="{{ $row }}" @click="close(); removeView(active)"><x-icon name="x" :size="15" class="text-fg-3" />Remove tab</button>
                    <button type="button" role="menuitem" x-show="type === 'documents'" class="{{ $row }}" @click="close(); pinPage({{ $p }})"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab({{ $p }}) ? 'Go to tab' : 'Pin to tab'"></span></button>
                @else
                    <button type="button" role="menuitem" class="{{ $row }}" @click="close(); pinPage({{ $p }})"><x-icon name="star" :size="15" class="text-fg-3" /><span x-text="pinnedTab({{ $p }}) ? 'Go to tab' : 'Pin to tab'"></span></button>
                @endif
                <button type="button" role="menuitem" class="{{ $row }} text-danger" @click="sure = true"><x-icon name="trash-2" :size="15" />Delete page</button>
            </div>
        </template>
        <div x-show="sure" class="flex flex-col gap-2 p-2 text-[13px]">
            <p class="text-fg-2" x-text="'Delete this page' + ({ 0: '?', 1: ' and the file in it?' }[$store.tasks.pageFiles({{ $p }}).length] || ' and the ' + $store.tasks.pageFiles({{ $p }}).length + ' files in it?') + ' Its tab goes too.'"></p>
            <div class="flex justify-end gap-2"><x-btn size="sm" @click="sure = false">Cancel</x-btn><x-btn size="sm" variant="danger" @click="close(); deletePage({{ $p }})">Delete</x-btn></div>
        </div>
    </div>
</x-popover>
