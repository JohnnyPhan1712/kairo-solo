@props(['list', 'bad' => 'false'])
{{-- Linked tasks as small chips (Blocked by / Blocking cells). `list`: Alpine expression for the tasks; `bad`: expression
     using `b` that is true when that link has a date conflict (red). A chip opens the task. --}}
<span {{ $attributes->merge(['class' => 'flex h-full min-w-0 items-center gap-1 overflow-hidden']) }}>
    <template x-for="b in {{ $list }}" :key="b.id">
        <button type="button" class="inline-flex h-6 min-w-0 max-w-40 items-center gap-1 rounded bg-raised px-1.5 text-[12px] hover:bg-hover" :class="({{ $bad }}) ? 'text-danger' : 'text-fg-2'"
                @click="panel = b.id" :title="b.title + (({{ $bad }}) ? ': the dates overlap' : '')">
            <x-icon-js expr="$store.tasks.checkIcon(b)" :size="12" x-bind:class="b.status === 'done' && 'text-ok' + (b.milestone ? ' fill-current' : '')" /><span class="truncate" x-text="b.title"></span>
        </button>
    </template>
</span>
