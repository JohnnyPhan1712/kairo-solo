{{-- Đợt 25: bảng Keyboard Shortcuts như Asana (phủ cả màn, ba cột; màu Kairo). Mở bằng Ctrl+/ hoặc nút ? ở đáy sidebar
     (sự kiện open-shortcuts). Chỉ liệt kê phím chạy thật: modules/shortcuts.js, các phím mặc định của editor (Tiptap),
     Enter/Ctrl+click/Shift+click của danh sách việc. 'Mod' là Ctrl, trên Mac là ⌘. Tab+D/M/A/P/Del (2026-11-27): việc đang
     chọn (thanh Selected tasks) trước, không thì việc đang mở. --}}
@php
    $cols = [
        [
            'Tasks' => [
                ['Quick add task', ['Tab', 'Q']],
                ['Complete task', ['Mod', '↵ Enter']],
                ['Close task details', ['Esc']],
                ['View full screen', ['Tab', 'X']],
                ['Jump to task description', ['Tab', 'R']],
                ['Comment on task', ['Tab', 'C']],
                ['Add subtask', ['Tab', 'S']],
                ['Set due date', ['Tab', 'D']],
                ['Set estimate', ['Tab', 'E']],
                ['Set planned date', ['Tab', 'L']],
                ['Assign to me', ['Tab', 'M']],
                ['Assign task', ['Tab', 'A']],
                ['Move to a project', ['Tab', 'P']],
                ['Delete task', ['Tab', 'Del']],
            ],
            'Task Actions' => [
                ['Select the task above / below', ['↑', '↓']],
                ['Select more tasks above / below', ['Shift', '↑ ↓']],
                ['Rename the selected task', ['↵ Enter']],
                ['Open the selected task', ['Tab', '↵ Enter']],
                ['Create a task below (while naming one)', ['↵ Enter']],
                ['Create a task above (while naming one)', ['Shift', '↵ Enter']],
                ['Move task up / down', ['Mod', '↑ ↓']],
                ['Move task to the section above / below', ['Mod', 'Shift', '↑ ↓']],
                ['Add a section after this one', ['Tab', 'N']],
                ['Multi-select individual tasks', ['Mod', 'Click']],
                ['Multi-select tasks in order', ['Shift', 'Click']],
                ['Paste tasks (one per line)', ['Mod', 'V']],
            ],
        ],
        [
            'Text Formatting' => [
                ['Bold', ['Mod', 'B']],
                ['Italics', ['Mod', 'I']],
                ['Underline', ['Mod', 'U']],
                ['Strikethrough', ['Mod', 'Shift', 'S']],
                ['Monospace', ['Mod', 'E']],
                ['Heading 1', ['Mod', 'Alt', '1']],
                ['Heading 2', ['Mod', 'Alt', '2']],
                ['Heading 3', ['Mod', 'Alt', '3']],
                ['Numbered list', ['Mod', 'Shift', '7']],
                ['Bulleted list', ['Mod', 'Shift', '8']],
                ['Checklist', ['Mod', 'Shift', '9']],
                ['Quote', ['Mod', 'Shift', 'B']],
                ['Code block', ['Mod', 'Alt', 'C']],
                ['Highlight', ['Mod', 'Shift', 'H']],
                ['Increase list indent', ['Tab']],
                ['Decrease list indent', ['Shift', 'Tab']],
                ['Insert menu', ['/']],
                ['Send comment', ['Mod', '↵ Enter']],
                ['Undo', ['Mod', 'Z']],
                ['Redo', ['Mod', 'Shift', 'Z']],
            ],
        ],
        [
            'My tasks' => [
                ['Jump to My tasks', ['Tab', 'Z']],
                ['Jump to Inbox', ['Tab', 'I']],
            ],
            'Inbox' => [
                ['Next / previous notification', ['J', 'K']],
                ['Open the selected notification', ['↵ Enter']],
                ['Archive', ['E']],
                ['Archive (alternative)', ['I']],
                ['Move back to Inbox (Archive tab)', ['U']],
                ['Go to Activity tab', ['A']],
                ['Go to Archive tab', ['D']],
            ],
            'Documents' => [
                ['Multi-select documents', ['Mod', 'Click']],
                ['Multi-select documents in order', ['Shift', 'Click']],
                ['Delete selected documents', ['Tab', 'Del']],
            ],
            'Other' => [
                ['Jump to Schedule', ['Tab', 'H']],
                ['Show/hide sidebar', ['Tab', 'O']],
                ['Search tasks and projects', ['Mod', 'K']],
                ['Search (like Asana)', ['Tab', '/']],
                ['Keyboard shortcuts', ['Mod', '/']],
            ],
        ],
    ];
    $kbd = 'inline-grid h-6 min-w-6 place-items-center rounded border border-line-strong bg-raised px-1.5 font-mono text-[12px] text-fg-2';
@endphp
<div x-data="{ open: false, mod: /Mac|iPhone|iPad/.test(navigator.platform) ? '⌘' : 'Ctrl' }" @open-shortcuts.window="open = true; $nextTick(() => $refs.close.focus())"
     x-show="open" x-cloak @keydown.escape.window.capture="open && ($event.stopImmediatePropagation(), open = false)" class="fixed inset-0 z-[60] overflow-y-auto bg-bg"
     role="dialog" aria-modal="true" aria-labelledby="sc-title">
    <div class="mx-auto max-w-[1340px] px-8 py-8">
        <div class="flex items-center gap-3">
            <h2 id="sc-title" class="text-[22px] font-semibold tracking-tight">Keyboard Shortcuts</h2>
            <span class="flex gap-1" aria-label="Shortcut: Control slash"><kbd class="{{ $kbd }}" x-text="mod">Ctrl</kbd><kbd class="{{ $kbd }}">/</kbd></span>
            <button type="button" x-ref="close" class="btn btn-quiet btn-icon ml-auto" @click="open = false" aria-label="Close"><x-icon name="x" :size="18" /></button>
        </div>
        <div class="mt-8 grid gap-x-12 gap-y-8 md:grid-cols-3">
            @foreach ($cols as $col)
                <div class="flex flex-col gap-6">
                    @foreach ($col as $title => $rows)
                        <section>
                            <h3 class="mb-1 text-[15px] font-semibold">{{ $title }}</h3>
                            <dl>
                                @foreach ($rows as [$label, $keys])
                                    <div class="flex items-center justify-between gap-4 border-b border-line py-1.5 text-[13px]">
                                        <dt class="text-fg-2">{{ $label }}</dt>
                                        <dd class="flex shrink-0 gap-1">
                                            @foreach ($keys as $k)
                                                @if ($k === 'Mod')<kbd class="{{ $kbd }}" x-text="mod">Ctrl</kbd>@else<kbd class="{{ $kbd }}">{{ $k }}</kbd>@endif
                                            @endforeach
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                        </section>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>
</div>
