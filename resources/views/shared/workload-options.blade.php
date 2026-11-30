{{-- Options của Workload (BR04.11): Zoom, Effort, Compare, Cost, Sort, như panel Options của Asana --}}
<div class="mt-4 flex flex-col">
    <label class="{{ $optRow }} cursor-pointer"><x-icon name="zoom-in" :size="17" class="text-fg-3" />Zoom
        <select class="input ml-auto h-8 w-36" aria-label="Zoom" @change="wlZoom($event.target.value)"><template x-for="(label, z) in wlZooms" :key="z"><option :value="z" x-text="label" :selected="wlOpts.zoom === z"></option></template></select></label>
    <label class="{{ $optRow }} cursor-pointer"><x-icon name="hourglass" :size="17" class="text-fg-3" />Effort
        <select class="input ml-auto h-8 w-36" aria-label="Effort" @change="setWl({ effort: $event.target.value })"><template x-for="(label, k) in wlEfforts" :key="k"><option :value="k" x-text="label" :selected="wlOpts.effort === k"></option></template></select></label>
    <label x-show="wlData?.currency && wlOpts.effort !== 'count'" class="{{ $optRow }} cursor-pointer"><x-icon name="wallet" :size="17" class="text-fg-3" />Cost
        <input type="checkbox" role="switch" class="switch ml-auto" :checked="wlOpts.cost" @change="setWl({ cost: $event.target.checked })"></label>
    <label x-show="project.timeTracking && wlOpts.effort === 'estimate'" class="{{ $optRow }} cursor-pointer"><x-icon name="refresh-cw" :size="17" class="text-fg-3" />Compare with actual time
        <input type="checkbox" role="switch" class="switch ml-auto" :checked="wlOpts.compare" @change="setWl({ compare: $event.target.checked })"></label>
    <label class="{{ $optRow }} cursor-pointer"><x-icon name="arrow-up-down" :size="17" class="text-fg-3" />Sort people
        <select class="input ml-auto h-8 w-36" aria-label="Sort people" @change="setWl({ sort: $event.target.value || null })"><option value="" :selected="!wlOpts.sort">Project order</option><option value="name" :selected="wlOpts.sort === 'name'">Name</option></select></label>
</div>
