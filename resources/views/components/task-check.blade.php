@props(['task' => 't', 'size' => 16])
{{-- The round check that completes a task. A milestone shows a diamond (filled once done), a task that waits for an open
     task an hourglass (D7, D9); it can still be completed. `task` is an Alpine expression. --}}
<button type="button" {{ $attributes->merge(['class' => 'tap shrink-0 enabled:hover:text-ok']) }} :class="{{ $task }}.status === 'done' ? 'text-ok' : 'text-fg-3'"
        :disabled="!$store.tasks.canRestore({{ $task }})" @click="$store.tasks.toggleDone({{ $task }})" :aria-label="({{ $task }}.status === 'done' ? 'Mark as not done: ' : 'Mark complete: ') + {{ $task }}.title" :title="$store.tasks.checkHint({{ $task }})">
    {{-- việc xong: vòng xanh tô đặc như Asana (symbol check-done ở app-shell) --}}
    <x-icon-js expr="{{ $task }}.status === 'done' && !{{ $task }}.milestone ? 'check-done' : $store.tasks.checkIcon({{ $task }})" :size="$size" x-bind:class="{{ $task }}.milestone && {{ $task }}.status === 'done' && 'fill-current'" />
</button>
