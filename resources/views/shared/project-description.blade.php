{{-- Ô Project description (BR03.06): tab Overview và Project settings › Project details, cùng $store.overview.description (store tự lưu khi giá trị đổi) --}}
<div>
    <template x-if="st.canEdit(code)">
        <div class="relative rounded-lg border transition-colors focus-within:border-accent {{ $box }}"
             x-data="editor($store.overview, { field: 'description', html: true, lazy: true, label: 'Project description', code, owner: () => st.project(code), placeholder: ({ editor }) => editor.isFocused ? 'Type / for menu' : 'What\'s this project about?' })"
             x-effect="sync($store.overview.description)" @focusin="focused = true" @focusout="leave($event)" @keydown.escape.capture="$el.held = !!(slash || emojiAt)" @keydown.escape="$el.held && $event.stopPropagation()">
            <div x-show="focused" x-cloak class="border-b border-line px-1 py-1">@include('shared.editor-bar', ['compact' => true])</div>
            <div data-editor-mount x-ignore class="rte -mx-px cursor-text px-2 py-1.5 text-[14px] {{ $min }}"></div>
        </div>
    </template>
    <template x-if="!st.canEdit(code)">
        <div>
            <div class="rte cmt break-words text-[14px]" x-html="$store.overview.description" x-effect="$nextTick(() => window.kairoTex($el, $store.overview.description))"></div>
            <p x-show="!$store.overview.description" class="text-[13px] text-fg-3">No description yet.</p>
        </div>
    </template>
</div>
