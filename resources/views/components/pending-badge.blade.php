@props(['show' => 't.pending', 'task' => 't'])
{{-- "Pending" label (BR03): a task given to someone who has not accepted it yet. $task is the Alpine expression of the task. --}}
<span x-show="{{ $show }}" x-cloak class="badge" :title="$store.tasks.pendingNote({{ $task }})"><x-icon name="hourglass" :size="11" />Pending</span>
