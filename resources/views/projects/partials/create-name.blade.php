<div class="flex flex-col gap-1.5">
    <label for="np-name" class="{{ $label }}">Project name</label>
    <input id="np-name" data-name x-model="name" class="input h-9" maxlength="100" autocomplete="off" :aria-invalid="err ? 'true' : null" aria-describedby="np-err" @input="err = ''">
    <p id="np-err" x-show="err" x-cloak class="text-[12px] text-danger" x-text="err"></p>
</div>
