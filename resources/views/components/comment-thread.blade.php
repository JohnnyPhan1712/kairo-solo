@props(['list', 'code', 'url' => 'null', 'label' => 'Comment', 'placeholder' => 'Add a comment or @mention a teammate', 'box' => true, 'owner' => 'null', 'newest' => 'false'])
{{-- Comments of a task (t.comments) or replies to a message (m.replies): a flat list, oldest first, then the box to write.
     Each one is drawn by comment-item (HTML from the editor since Đợt 24, plain text before). Only the writer edits or
     deletes a comment; a viewer of the project only reads (BR04.06). $list, $code and $url (where the real app POSTs a new
     comment) are Alpine expressions; $newest (Alpine) turns the order round. --}}
<div class="flex flex-col gap-3">
    <ul x-show="{{ $list }}.length" class="flex flex-col gap-3">
        <template x-for="c in ({{ $newest }} ? [...{{ $list }}].reverse() : {{ $list }})" :key="c.id">
            <li><x-comment-item :list="$list" :code="$code" :owner="$owner" /></li>
        </template>
    </ul>

    {{-- box = false: the task details put the box at the bottom of the panel instead (always in view, like Asana's) --}}
    @if ($box)
        <x-comment-box :list="$list" :code="$code" :url="$url" :label="$label" :placeholder="$placeholder" :owner="$owner" />
    @endif
</div>
