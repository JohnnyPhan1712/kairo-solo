{{-- Hộp "Add tasks via email" của dự án (2026-11-30, như Customize › Emails của Asana): địa chỉ x+p{id}@ (BR13.10), chỉ Chủ dự án,
     Editor, dự án chưa lưu trữ. Mở bằng sự kiện project-email từ menu ⌄ của dự án (head.blade.php). --}}
@php $address = \App\Services\EmailToTaskService::shared($project); @endphp
<div x-data="{ mail: false, copied: false, copy(v) { navigator.clipboard.writeText(v).then(() => { this.copied = true; setTimeout(() => this.copied = false, 1600) }, () => {}) } }" @project-email.window="mail = true">
    <template x-if="mail">
        <div class="fixed inset-0 z-50 grid grid-cols-1 place-items-center bg-black/55 p-4" @click.self="mail = false" @keydown.escape.window="mail = false" x-init="$nextTick(() => $el.querySelector('button').focus())">
            <section role="dialog" aria-modal="true" aria-labelledby="project-mail-title" class="panel-slide w-[540px] max-w-full rounded-lg border border-line-strong bg-panel shadow-[0_24px_60px_-12px_var(--shade)]">
                <div class="flex items-center border-b border-line px-6 py-4">
                    <h2 id="project-mail-title" class="text-[17px] font-semibold">Add tasks via email</h2>
                    <button type="button" class="btn btn-quiet btn-icon ml-auto" @click="mail = false" aria-label="Close"><x-icon name="x" :size="16" /></button>
                </div>
                <div class="flex flex-col gap-3 px-6 py-5 text-[13px]">
                    <p>To add new tasks to this project, send emails to the address provided.</p>
                    <div class="flex items-center gap-2">
                        <input class="input num h-9 flex-1" readonly value="{{ $address }}" aria-label="Project email address" @focus="$el.select()">
                        <x-btn icon="copy" @click="copy({{ \Illuminate\Support\Js::from($address) }})"><span x-text="copied ? 'Copied' : 'Copy'"></span></x-btn>
                    </div>
                    <ul class="list-disc space-y-1 pl-6 text-fg-2">
                        <li>Send it from an email you confirmed in Settings › Account, with this address in To or Cc (not Bcc)</li>
                        <li>If the first person in To with a Kairo account can edit this project, the task is assigned to them; otherwise it stays unassigned</li>
                        <li>The task goes to the first section</li>
                    </ul>
                    <a href="{{ url('/settings/inbox-address') }}" class="w-fit text-accent-text hover:underline">Learn more</a>
                </div>
            </section>
        </div>
    </template>
</div>
