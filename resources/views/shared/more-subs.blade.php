{{-- 2026-12-01, như Asana: việc con bị bộ lọc ẩn gom thành một dòng; bấm thì hiện hết việc con của việc cha này. $t: biểu thức Alpine của việc cha --}}
<button type="button" class="flex items-center gap-1.5 rounded px-1 text-[12px] text-fg-3 hover:bg-hover hover:text-fg-2" @click.stop="moreSubs.push({{ $t }}.id)"
        :aria-label="'Load ' + subsHidden({{ $t }}) + ' more subtasks of ' + {{ $t }}.title"><x-icon name="chevron-down" :size="13" />Load more subtasks</button>
