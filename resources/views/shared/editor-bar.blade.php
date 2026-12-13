{{-- The editor's toolbar (plan D10, like Asana's page toolbar), its "/" menu and its file chooser. Sits inside
     x-data="editor(...)" (resources/js/editor.js). Buttons keep the focus in the text (mousedown does not take it).
     $compact (Đợt 14, mô tả của việc như Asana): + , hoàn tác/làm lại, Normal text, đậm, nghiêng, gạch ngang, gạch chân,
     link, tô nổi, mã, danh sách, `...` (danh sách số, checklist, trích dẫn). --}}
@php
    $compact ??= false;
    $comment ??= false;
    $only ??= null; // 'menus': chỉ danh sách "@"/"/", bảng emoji, ô chọn tệp (ô bình luận đơn giản, Đợt 24) // Đợt 24: ô bình luận như Asana, không có nút + chèn khối và hoàn tác/làm lại
    $b = 'tb-btn';
    $sep = '<span class="mx-1 h-5 w-px shrink-0 bg-line" aria-hidden="true"></span>';
    $item = 'flex w-full items-center gap-2.5 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover';
    $marks = [
        ['bold', 'Bold', 'Ctrl+B', 'c.toggleBold()'],
        ['italic', 'Italic', 'Ctrl+I', 'c.toggleItalic()'],
        ['strike', 'Strikethrough', 'Ctrl+Shift+S', 'c.toggleStrike()'],
        ['underline', 'Underline', 'Ctrl+U', 'c.toggleUnderline()'],
        ['highlight', 'Highlight', 'Ctrl+Shift+H', 'c.toggleHighlight()'],
        ['code', 'Inline code', 'Ctrl+E', 'c.toggleCode()'],
        ['blockquote', 'Quote', 'Ctrl+Shift+B', 'c.toggleBlockquote()'],
    ];
    // Thứ tự gọn: bốn kiểu chữ, rồi link, rồi tô nổi và mã
    [$marks, $after] = $compact ? [array_slice($marks, 0, 4), array_slice($marks, 4, 2)] : [$marks, []];
    $icons = ['bold' => 'bold', 'italic' => 'italic', 'strike' => 'strikethrough', 'underline' => 'underline', 'highlight' => 'highlighter', 'code' => 'code', 'blockquote' => 'text-quote'];
@endphp
@unless ($only === 'menus')
<div class="flex min-w-0 items-center gap-0.5 {{ $compact ? 'flex-wrap' : '' }}" role="toolbar" aria-label="Formatting" @mousedown="$event.target.closest('button') && $event.preventDefault()">
    @unless ($comment)
    {{-- Insert: the blocks of the "/" menu --}}
    <x-popover panel-class="max-h-96 w-56 overflow-y-auto p-1">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="Insert a block" title="Insert a block (or type /)" :disabled="!ready"><x-icon name="plus" :size="17" /></button>
        </x-slot:trigger>
        <ul role="menu" aria-label="Insert a block">
            <template x-for="(it, i) in blocks" :key="it.key">
                <li><div x-show="i && blocks[i - 1].group !== it.group" class="my-1 border-t border-line" role="separator"></div><button type="button" role="menuitem" class="{{ $item }}" @click="close(); insert(it)"><x-icon-js expr="it.icon" :size="16" class="text-fg-3" /><span x-text="it.label"></span></button></li>
            </template>
        </ul>
    </x-popover>
    {!! $sep !!}
    <button type="button" class="{{ $b }}" @click="run((c) => c.undo())" :disabled="!can('undo')" aria-label="Undo" title="Undo (Ctrl+Z)"><x-icon name="undo-2" :size="16" /></button>
    <button type="button" class="{{ $b }}" @click="run((c) => c.redo())" :disabled="!can('redo')" aria-label="Redo" title="Redo (Ctrl+Shift+Z)"><x-icon name="redo-2" :size="16" /></button>
    {!! $sep !!}
    @endunless
    {{-- Text style --}}
    <x-popover panel-class="w-48 p-1">
        <x-slot:trigger>
            <button type="button" class="flex h-8 w-[8.5rem] items-center gap-1.5 rounded-md px-2 text-[13px] text-fg-2 hover:bg-hover hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="listbox" aria-label="Text style" :disabled="!ready">
                <x-icon name="pilcrow" :size="15" class="text-fg-3" /><span class="truncate" x-text="style"></span><x-icon name="chevron-down" :size="14" class="ml-auto text-fg-3" />
            </button>
        </x-slot:trigger>
        <ul role="listbox" aria-label="Text style">
            <li><button type="button" role="option" :aria-selected="style === 'Normal text'" class="{{ $item }}" @click="run((c) => c.setParagraph()); close()">Normal text</button></li>
            {{-- 2026-11-24: tên ngắn như menu Turn into của Asana, ô không bị cắt chữ --}}
            @foreach ([1 => ['Heading 1', 'text-[19px] font-semibold'], 2 => ['Heading 2', 'text-[16px] font-semibold'], 3 => ['Heading 3', 'text-[14px] font-semibold']] as $level => [$name, $cls])
                <li><button type="button" role="option" :aria-selected="style === '{{ $name }}'" class="{{ $item }} {{ $cls }}" @click="run((c) => c.setHeading({ level: {{ $level }} })); close()">{{ $name }}</button></li>
            @endforeach
        </ul>
    </x-popover>
    {{-- 2026-11-24, như Asana: con trỏ trong code block thì ẩn các nút định dạng chữ (không có tác dụng trong code) --}}
    <div class="contents" x-show="!is('codeBlock')">
    {!! $sep !!}
    @foreach ($marks as [$mark, $label, $keys, $cmd])
        <button type="button" class="{{ $b }}" @click="run((c) => {{ $cmd }})" :aria-pressed="is('{{ $mark }}')" aria-label="{{ $label }}" title="{{ $label }} ({{ $keys }})" :disabled="!ready"><x-icon :name="$icons[$mark]" :size="16" /></button>
    @endforeach
    {{-- Link: http(s) only; with nothing selected the address becomes the text --}}
    <x-popover panel-class="w-80 p-3">
        <x-slot:trigger>
            <button type="button" class="{{ $b }}" @click="openLink(); toggle(); $nextTick(() => $refs.linkInput && $refs.linkInput.focus())" :aria-pressed="is('link')" :aria-expanded="open" aria-haspopup="dialog" aria-label="Link" title="Link" :disabled="!ready"><x-icon name="link" :size="16" /></button>
        </x-slot:trigger>
        <form class="flex flex-col gap-2" @submit.prevent="applyLink() && close()">
            <label class="flex flex-col gap-2 text-[12px] font-semibold text-fg-3">Link address
                <input x-ref="linkInput" class="input font-normal" x-model="link" placeholder="https://…" autocomplete="off">
            </label>
            <div class="flex items-center gap-2">
                <x-btn size="sm" variant="danger" x-show="is('link')" @click="unlink(); close()">Remove link</x-btn>
                <x-btn size="sm" class="ml-auto" @click="close()">Cancel</x-btn>
                <x-btn size="sm" variant="primary" type="submit">Apply</x-btn>
            </div>
        </form>
    </x-popover>
    @foreach ($after as [$mark, $label, $keys, $cmd])
        <button type="button" class="{{ $b }}" @click="run((c) => {{ $cmd }})" :aria-pressed="is('{{ $mark }}')" aria-label="{{ $label }}" title="{{ $label }} ({{ $keys }})" :disabled="!ready"><x-icon :name="$icons[$mark]" :size="16" /></button>
    @endforeach
    </div>
    @if ($compact)
        <button type="button" class="{{ $b }}" @click="run((c) => c.toggleBulletList())" :aria-pressed="is('bulletList')" aria-label="Bulleted list" title="Bulleted list" :disabled="!ready"><x-icon name="list" :size="16" /></button>
        <x-popover panel-class="w-48 p-1" align="right">
            <x-slot:trigger>
                <button type="button" class="{{ $b }}" @click="toggle()" :aria-expanded="open" aria-haspopup="menu" aria-label="More formatting" title="More formatting" :disabled="!ready"><x-icon name="ellipsis" :size="16" /></button>
            </x-slot:trigger>
            <ul role="menu" aria-label="More formatting">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.toggleOrderedList()); close()"><x-icon name="list-ordered" :size="15" class="text-fg-3" />Numbered list</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.toggleTaskList()); close()"><x-icon name="list-todo" :size="15" class="text-fg-3" />Checklist</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.toggleBlockquote()); close()"><x-icon name="text-quote" :size="15" class="text-fg-3" />Quote</button></li>
            </ul>
        </x-popover>
    @endif
    {{-- Table tools, while the cursor is in a table --}}
    <template x-if="is('table')">
        <x-popover panel-class="w-52 p-1">
            <x-slot:trigger>
                <button type="button" class="ml-1 flex h-8 items-center gap-1 rounded-md px-2 text-[13px] text-fg-2 hover:bg-hover hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="table" :size="15" />Table<x-icon name="chevron-down" :size="14" class="text-fg-3" /></button>
            </x-slot:trigger>
            <ul role="menu" aria-label="Table">
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.addRowBefore()); close()">Add row above</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.addRowAfter()); close()">Add row below</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.addColumnBefore()); close()">Add column left</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.addColumnAfter()); close()">Add column right</button></li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.toggleHeaderRow()); close()">Toggle header row</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.toggleHeaderColumn()); close()">Toggle header column</button></li>
                <li class="my-1 border-t border-line"></li>
                <li role="none" class="px-2 py-1">
                    <div aria-hidden="true" class="mb-1 text-[11px] font-semibold text-fg-3">Cell alignment</div>
                    <div role="group" aria-label="Cell alignment" class="flex items-center gap-1">
                        @foreach (['left' => ['Align left', 'align-left'], 'center' => ['Align center', 'align-center'], 'right' => ['Align right', 'align-right']] as $ak => [$al, $ai])
                            <button type="button" role="menuitem" class="grid h-7 flex-1 place-items-center rounded border border-line text-fg-2 hover:bg-hover hover:text-fg" aria-label="{{ $al }}" title="{{ $al }}" @click="run((c) => c.setCellAttribute('align', '{{ $ak }}')); close()"><x-icon :name="$ai" :size="14" /></button>
                        @endforeach
                    </div>
                </li>
                <li role="none" class="px-2 py-1">
                    <div aria-hidden="true" class="mb-1 text-[11px] font-semibold text-fg-3">Cell color</div>
                    <div role="group" aria-label="Cell color" class="rte-tbl-swatches">
                        <button type="button" role="menuitem" class="rte-tbl-swatch is-clear" aria-label="Default cell background" title="Default" @click="run((c) => c.setCellAttribute('bg', null)); close()"><x-icon name="x" :size="11" /></button>
                        @foreach (['gray' => 'Gray', 'blue' => 'Blue', 'green' => 'Green', 'amber' => 'Amber', 'red' => 'Red', 'purple' => 'Purple', 'pink' => 'Pink', 'teal' => 'Teal'] as $bk => $bl)
                            <button type="button" role="menuitem" class="rte-tbl-swatch" data-bg="{{ $bk }}" aria-label="{{ $bl }} cell background" title="{{ $bl }}" @click="run((c) => c.setCellAttribute('bg', '{{ $bk }}')); close()"></button>
                        @endforeach
                    </div>
                </li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.deleteRow()); close()">Delete row</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.deleteColumn()); close()">Delete column</button></li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="run((c) => c.deleteTable()); close()"><x-icon name="trash-2" :size="15" />Delete table</button></li>
            </ul>
        </x-popover>
    </template>
    {{-- Columns tools, while the cursor is inside a 2-3 column layout --}}
    <template x-if="is('columns')">
        <x-popover panel-class="w-48 p-1">
            <x-slot:trigger>
                <button type="button" class="ml-1 flex h-8 items-center gap-1 rounded-md px-2 text-[13px] text-fg-2 hover:bg-hover hover:text-fg" @click="toggle()" :aria-expanded="open" aria-haspopup="menu"><x-icon name="columns-2" :size="15" />Columns<x-icon name="chevron-down" :size="14" class="text-fg-3" /></button>
            </x-slot:trigger>
            <ul role="menu" aria-label="Columns">
                <li><button type="button" role="menuitemradio" :aria-checked="is('columns', { cols: 2 })" class="{{ $item }}" @click="run((c) => c.setColumnCount(2)); close()"><x-icon name="check" :size="14" class="text-fg-2" x-bind:class="!is('columns', { cols: 2 }) && 'invisible'" />2 columns</button></li>
                <li><button type="button" role="menuitemradio" :aria-checked="is('columns', { cols: 3 })" class="{{ $item }}" @click="run((c) => c.setColumnCount(3)); close()"><x-icon name="check" :size="14" class="text-fg-2" x-bind:class="!is('columns', { cols: 3 }) && 'invisible'" />3 columns</button></li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.unwrapColumns()); close()">Unwrap columns</button></li>
                <li><button type="button" role="menuitem" class="{{ $item }}" @click="run((c) => c.deleteCurrentColumn()); close()">Delete current column</button></li>
                <li class="my-1 border-t border-line"></li>
                <li><button type="button" role="menuitem" class="{{ $item }} text-danger" @click="run((c) => c.deleteColumns()); close()"><x-icon name="trash-2" :size="15" />Delete columns</button></li>
            </ul>
        </x-popover>
    </template>
</div>

@endunless

{{-- The "/" menu (the same blocks, filtered by what follows the slash; arrows and Enter pick one) --}}
{{-- Đợt 24: cùng khung cho danh sách "@" (người, có avatar); khối có vạch chia nhóm như Asana --}}
<ul x-cloak x-show="slash" role="listbox" :aria-label="slash && slash.kind === 'mention' ? 'Mention a member' : 'Insert a block'" class="fixed z-50 max-h-80 w-60 overflow-y-auto rounded-lg border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]" :style="slash && slash.pos">
    <template x-for="(it, i) in (slash ? slash.items : [])" :key="it.key">
        <li role="option" :aria-selected="slash.i === i" x-effect="slash && slash.i === i && $el.scrollIntoView({ block: 'nearest' })">
            <div x-show="i && slash.items[i - 1].group !== it.group" class="my-1 border-t border-line" role="separator"></div>
            <button type="button" tabindex="-1" class="{{ $item }}" :class="slash.i === i && 'bg-hover'" @mousedown.prevent="slashPick(i)" @mouseenter="slash.i = i">
                <template x-if="it.person"><x-avatar-js expr="it.label" :size="20" /></template>
                <template x-if="!it.person"><x-icon-js expr="it.icon" :size="16" class="text-fg-3" /></template>
                <span class="truncate" x-text="it.label"></span>
            </button>
        </li>
    </template>
    <li x-show="slash && !slash.items.length" class="px-2 py-1.5 text-[12px] text-fg-3" x-text="slash && slash.kind === 'mention' ? 'No member matches. Only members of this project can be mentioned.' : 'No block matches. Esc closes this menu.'"></li>
</ul>
{{-- 2026-11-24, menu nút 6 chấm như Asana: Turn into (menu con khi rê hoặc bấm), Duplicate, Delete. Bảng, ảnh, công thức
     không đổi loại được nên không có Turn into. --}}
<template x-if="block">
    <div class="fixed z-50 flex gap-1" :class="block.up ? 'items-end' : 'items-start'" :style="block.style" @click.outside="$event.target.closest('.rte-handle') || (block = null)"
         @keydown.escape.stop.prevent="closeBlock()" @keydown="blockKey($event)" x-init="$nextTick(() => [...$el.querySelectorAll('button')].find((b) => b.offsetParent)?.focus({ preventScroll: true }))">
        <ul role="menu" aria-label="Block options" class="w-40 rounded-md border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
            <li x-show="block.current"><button type="button" role="menuitem" aria-haspopup="menu" :aria-expanded="block.turn" class="{{ $item }}" :class="block.turn && 'bg-hover'"
                    @mouseenter="block.turn = true" @click="block.turn = true">
                <x-icon name="type" :size="16" class="text-fg-3" />Turn into<x-icon name="chevron-right" :size="14" class="ml-auto text-fg-3" /></button></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @mouseenter="block.turn = false" @click="duplicateBlock()"><x-icon name="copy-plus" :size="16" class="text-fg-3" />Duplicate</button></li>
            <li class="my-1 border-t border-line" role="separator"></li>
            <li><button type="button" role="menuitem" class="{{ $item }}" @mouseenter="block.turn = false" @click="deleteBlock()"><x-icon name="trash-2" :size="16" class="text-fg-3" />Delete</button></li>
        </ul>
        <ul x-show="block.turn" role="menu" aria-label="Turn into" class="w-48 rounded-md border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]">
            <template x-for="(t, i) in turns" :key="t.key">
                <li><div x-show="i && turns[i - 1].group !== t.group" class="my-1 border-t border-line" role="separator"></div>
                    <button type="button" role="menuitemradio" :aria-checked="block.current === t.key" class="{{ $item }}" @click="turnInto(t)">
                        <x-icon name="check" :size="14" class="text-fg-2" x-bind:class="block.current !== t.key && 'invisible'" /><x-icon-js expr="t.icon" :size="16" class="text-fg-3" /><span x-text="t.label"></span></button></li>
            </template>
        </ul>
    </div>
</template>
{{-- 2026-11-24: ngôn ngữ của code block (tiptap.js, Code), như Asana: ô tìm, None đầu tiên, dấu ✓ ở ngôn ngữ đang dùng --}}
<template x-if="lang">
    <div class="fixed z-50 w-56 rounded-md border border-line-strong bg-raised p-1 shadow-[0_18px_40px_-10px_var(--shade)]" :style="lang.style"
         @click.outside="$event.target.closest('.rte-code-lang') || (lang = null)" @keydown.escape.stop.prevent="lang = null; refocus()">
        <label class="flex h-8 items-center gap-2 rounded-md border border-accent bg-bg px-2">
            <x-icon name="search" :size="14" class="text-fg-3" />
            <input x-model="lang.q" @input="lang.i = 0" x-init="$nextTick(() => $el.focus({ preventScroll: true }))" placeholder="Search for a language…" aria-label="Search for a language"
                   role="combobox" aria-controls="code-langs" :aria-activedescendant="'code-lang-' + lang.i" autocomplete="off"
                   @keydown.arrow-down.prevent="langStep(1)" @keydown.arrow-up.prevent="langStep(-1)" @keydown.enter.prevent="pickLang(langList[lang.i])"
                   class="min-w-0 flex-1 border-0 bg-transparent p-0 text-[13px] focus:ring-0 focus:outline-none">
        </label>
        <ul id="code-langs" role="listbox" aria-label="Language" class="mt-1 max-h-64 overflow-y-auto">
            <template x-for="(l, i) in langList" :key="l.id">
                <li :id="'code-lang-' + i" role="option" :aria-selected="lang.cur === l.id" x-effect="lang.i === i && $el.scrollIntoView({ block: 'nearest' })">
                    <button type="button" tabindex="-1" class="{{ $item }}" :class="lang.i === i && 'bg-hover'" @mouseenter="lang.i = i" @click="pickLang(l)">
                        <x-icon name="check" :size="14" class="text-fg-2" x-bind:class="lang.cur !== l.id && 'invisible'" /><span x-text="l.label"></span></button>
                </li>
            </template>
            <li x-show="!langList.length" class="px-2 py-1.5 text-[12px] text-fg-3">No language matches</li>
        </ul>
    </div>
</template>
{{-- Đợt 24: bảng emoji mở từ "/" Emoji, ở chỗ con trỏ --}}
<template x-if="emojiAt">
    <div class="fixed z-50 rounded-lg border border-line-strong bg-raised p-2 shadow-[0_18px_40px_-10px_var(--shade)]" :style="emojiAt"
         @click.outside="emojiAt = null" @keydown.escape.stop="emojiAt = null; focus('end')">
        <x-emoji-picker pick="insertEmoji(e)" />
    </div>
</template>
{{-- 2026-11-22: sửa công thức (LaTeX), xem trước bằng KaTeX; Enter lưu, Shift+Enter xuống dòng, Esc hủy. Tối đa 2000 ký tự như máy chủ (Html) giữ --}}
<template x-if="math">
    <div class="fixed z-50 w-80 rounded-lg border border-line-strong bg-raised p-2 shadow-[0_18px_40px_-10px_var(--shade)]" :style="math.style" role="dialog" aria-label="Edit equation"
         @click.outside="saveMath()" @keydown.escape.stop.prevent="closeMath()">
        <textarea x-model="math.latex" x-init="$nextTick(() => $el.focus())" rows="2" maxlength="2000" spellcheck="false" class="input w-full resize-y py-1.5 font-mono text-[13px]"
                  aria-label="LaTeX" placeholder="e.g. \frac{a}{b} or x^2 + y^2 = r^2" @keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); saveMath() }"></textarea>
        <div class="tex-preview mt-2 min-h-9 overflow-x-auto rounded-md bg-bg px-2 py-1.5 text-center text-fg" x-effect="texPreview($el, math.latex)" aria-live="polite"></div>
        <div class="mt-2 flex items-center gap-1.5">
            <button type="button" class="btn btn-quiet btn-sm text-danger" @click="removeMath()"><x-icon name="trash-2" :size="14" />Remove</button>
            <span class="ml-auto text-[11px] text-fg-3">Enter to save</span>
            <x-btn variant="primary" size="sm" @click="saveMath()">Done</x-btn>
        </div>
    </div>
</template>
<input type="file" data-editor-pick multiple class="hidden" tabindex="-1" aria-hidden="true" @change="insertFiles([...$event.target.files]); $event.target.value = ''">
