{{-- Dải trạng thái phía trên lưới: In review (khóa với mình), Approved (khóa cả người duyệt), Rejected (kèm lời người duyệt), người khác --}}
<div class="flex flex-col gap-2 px-6 pb-3 text-[13px] max-md:px-4" x-show="data" x-cloak>
    <p x-show="data?.status === 'submitted'" class="flex items-start gap-2 rounded-md bg-accent-soft px-3 py-2">
        <x-icon name="lock" :size="14" class="mt-0.5 shrink-0" />
        <span><span x-text="'Submitted ' + when(data?.submitted_at) + (data?.submitted_by ? ' by ' + data.submitted_by : '') + '.'"></span>
            <span x-text="own ? ' Recall the submission to change your time.' : data?.full ? ' Approve or reject it.' : data?.reviewable ? ' You can still change its time, or approve or reject it.' : ' You can still change its time. Another reviewer approves it.'"></span>
            <span x-show="data?.note" class="mt-1 block text-fg-2" x-text="'Note: ' + data?.note"></span></span>
    </p>
    <p x-show="data?.status === 'approved'" class="flex items-start gap-2 rounded-md bg-hover px-3 py-2">
        <x-icon name="lock" :size="14" class="mt-0.5 shrink-0 text-success" />
        <span x-text="'Approved by ' + (data?.reviewed_by || 'a reviewer') + ' ' + when(data?.reviewed_at) + '. No one can change this week until the approval is recalled.'"></span>
    </p>
    <p x-show="data?.status === 'rejected'" class="flex items-start gap-2 rounded-md bg-hover px-3 py-2">
        <x-icon name="info" :size="14" class="mt-0.5 shrink-0 text-danger" />
        <span><span x-text="'Rejected by ' + (data?.reviewed_by || 'a reviewer') + ' ' + when(data?.reviewed_at) + '.' + (own ? ' Change your time and submit it again.' : '')"></span>
            <span x-show="data?.review_note" class="mt-1 block text-fg-2" x-text="'Note: ' + data?.review_note"></span></span>
    </p>
    <p x-show="!own" class="flex items-center gap-2 text-fg-2"><x-icon name="info" :size="14" class="text-fg-3" /><span x-text="data?.full ? 'You review this whole week. On projects you are not in, you only see the project and the hours.' : 'Only the time on projects you own.' + (data?.elsewhere ? ' This week also has time on other projects.' : '')"></span></p>
</div>
