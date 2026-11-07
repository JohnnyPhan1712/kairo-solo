{{-- Planner | Day | Week, in the board's bar and in the grid's (mockup/_planner gives $views). planner.js binds every
     [data-view] button and keeps aria-pressed on the mode shown. --}}
<div class="flex items-center gap-1 rounded-md bg-raised p-0.5 text-[12px] w-fit" role="group" aria-label="View">
    @foreach ($views as $k => $label)
        <button type="button" data-view="{{ $k }}" aria-pressed="false" class="px-2.5 py-0.5 rounded text-fg-2 hover:text-fg">{{ $label }}</button>
    @endforeach
</div>
