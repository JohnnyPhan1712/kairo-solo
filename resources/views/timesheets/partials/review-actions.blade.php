{{-- Ô trạng thái của người duyệt như Asana ($person, $status, $elsewhere: biểu thức Alpine). Not submitted, Rejected › Submit on behalf (kèm
     note); To review › Approve, Reject (kèm note); Approved, Rejected › Recall approval. decide() trong modules/timesheet.js. --}}
@php $item = 'flex w-full items-center gap-2 h-8 px-2 rounded-md text-[13px] text-left hover:bg-hover'; @endphp
<x-popover panel-class="w-72 max-w-[calc(100vw-1rem)] p-1" align="right">
    <x-slot:trigger>
        <button type="button" class="inline-flex h-8 items-center gap-1.5 rounded-md border border-line-strong px-2.5 text-[13px] font-semibold hover:bg-hover"
                :class="{ 'text-accent-text': {{ $status }} === 'submitted', 'text-success': {{ $status }} === 'approved', 'text-danger': {{ $status }} === 'rejected' }"
                @click="toggle(); note = ''" :aria-expanded="open" aria-haspopup="menu">
            <span x-text="statusLabel({{ $status }}, false)"></span><x-icon name="chevron-down" :size="13" class="text-fg-3" />
        </button>
    </x-slot:trigger>
    <div x-data="{ act: '' }" x-effect="open || (act = '')" class="text-[13px]">
        <p x-show="{{ $elsewhere }} && ({{ $status }} !== 'approved')" class="px-2 pb-1.5 pt-1 text-[12px] text-fg-3">This week also has time on projects you don’t own. You review the whole week.</p>
        <div x-show="!act" role="menu">
            <button type="button" role="menuitem" x-show="{{ $status }} === 'submitted'" class="{{ $item }}" @click="decide({{ $person }}, 'approve').then((ok) => ok && close())"><x-icon name="check" :size="14" />Approve</button>
            <button type="button" role="menuitem" x-show="{{ $status }} === 'submitted'" class="{{ $item }}" @click="act = 'reject'"><x-icon name="x" :size="14" />Reject…</button>
            <button type="button" role="menuitem" x-show="{{ $status }} === 'approved' || {{ $status }} === 'rejected'" class="{{ $item }}" @click="decide({{ $person }}, 'recall').then((ok) => ok && close())"><x-icon name="undo-2" :size="14" />Recall approval</button>
            <button type="button" role="menuitem" x-show="!{{ $status }} || {{ $status }} === 'rejected'" class="{{ $item }}" @click="act = 'submit'"><x-icon name="circle-check" :size="14" />Submit on behalf…</button>
        </div>
        <form x-show="act" x-cloak class="flex flex-col gap-2 p-2" @submit.prevent="decide({{ $person }}, act).then((ok) => ok && close())">
            <label class="flex flex-col gap-1"><span class="text-fg-3">Note (optional)</span>
                <textarea x-model="note" rows="3" maxlength="2000" class="input py-1.5" :placeholder="act === 'reject' ? 'Say what to change' : 'Add a note'"></textarea></label>
            <div class="flex justify-end gap-2">
                <x-btn size="sm" @click="act = ''">Back</x-btn>
                <x-btn size="sm" variant="primary" type="submit" ::disabled="busy"><span x-text="act === 'reject' ? 'Reject' : 'Submit'"></span></x-btn>
            </div>
        </form>
    </div>
</x-popover>
