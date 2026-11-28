{{-- Phím tắt nhóm 2: ô tạo việc chen giữa các hàng List (Enter / Shift+Enter khi đang sửa tên), xem addAt trong tasks/view-select.js --}}
<div class="flex h-9 items-center border-b border-line {{ $pad }}" role="row"><div role="cell" class="contents">
    <input data-add-at x-model="draft" @keydown.enter.prevent="$event.isComposing || $event.keyCode === 229 || addHere($event.shiftKey)" @keydown.escape.stop="addAt = null; draft = ''" @blur="$el.offsetParent && addHere(null)"
           placeholder="Write a task name" aria-label="Task name" autocomplete="off" class="w-full border-0 bg-transparent p-0 text-[13px] focus:outline-none focus:ring-0">
</div></div>
