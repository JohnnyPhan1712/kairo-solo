{{-- Settings › Profile (hộp Settings, Đợt 25): tên, email, About me, ngày tạo tài khoản, Out of office như Asana.
     Đợt 26: giờ làm việc sang Settings › Schedule. Mật khẩu ở Settings › Account. --}}
<x-app-shell title="Profile" active="settings">
    <x-settings-tabs active="profile" />
    @if (session('status'))
        <div x-data x-init="$dispatch('app-toast', @js(session('status')))"></div>
    @endif
    <form method="POST" action="{{ route('profile.update') }}" class="px-6 pb-8 max-w-[640px] flex flex-col gap-5">
        @csrf
        @method('PATCH')
        <x-field label="Name" for="p-name" :error="$errors->first('name')">
            <input id="p-name" name="name" class="input" value="{{ old('name', $user->name) }}" required autocomplete="name" @error('name') aria-invalid="true" @enderror>
        </x-field>
        {{-- Q13 (2026-11-29): email đăng nhập do quản trị viên cấp, không sửa ở đây; gửi thư từ email khác thì thêm ở Other emails --}}
        <x-field label="Email" for="p-email">
            <input id="p-email" class="input" type="email" value="{{ $user->email }}" readonly aria-describedby="p-email-help">
            <p id="p-email-help" class="mt-1 text-[12px] text-fg-3">Your sign-in email can’t be changed. To send tasks from another email, add it under Other emails.</p>
        </x-field>
        <x-field label="About me" for="p-about" :error="$errors->first('about')">
            <textarea id="p-about" name="about" rows="3" maxlength="500" class="input h-auto py-2" placeholder="I usually work in the evenings. Feel free to give me a task with a due date anytime.">{{ old('about', $user->about) }}</textarea>
        </x-field>
        {{-- Như Asana: Out of office ngay trong Profile --}}
        <div class="flex items-center gap-3 rounded-lg border border-line bg-panel p-4">
            <div class="min-w-0 flex-1">
                <p class="font-semibold">Out of office</p>
                <p class="mt-0.5 text-[12px] text-fg-3" x-data x-text="$store.away?.until ? 'Away until ' + new Date($store.away.until + 'T00:00').toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : 'Let your teammates know when you are away.'"></p>
            </div>
            <button type="button" class="btn" @click="$dispatch('open-away')"><x-icon name="calendar" :size="15" />Set out of office</button>
        </div>
        <p class="text-[12px] text-fg-3">Signed up on {{ $user->created_at?->tz($user->timezone)->format('M j, Y') }}</p>

        <div class="flex items-center gap-2 pt-2">
            <x-btn variant="primary" type="submit">Save</x-btn>
        </div>
    </form>

    {{-- Email forwarding kiểu Asana (2026-11-28): email phụ chỉ để nhận ra người gửi thư tới địa chỉ chung; xác minh bằng link 24 giờ --}}
    <section aria-labelledby="other-emails" class="px-6 pb-8 max-w-[640px] flex flex-col gap-3">
        <div>
            <h2 id="other-emails" class="text-[15px] font-semibold">Other emails</h2>
            <p class="mt-0.5 text-[12px] text-fg-3">Emails you send to Kairo from these addresses become your tasks. They can’t be used to sign in.</p>
        </div>
        @if ($emails->isNotEmpty())
            <ul class="flex flex-col divide-y divide-line rounded-md border border-line">
                @foreach ($emails as $e)
                    <li class="flex items-center gap-3 px-3 py-1.5">
                        <span class="min-w-0 flex-1 truncate text-[13px]">{{ $e->email }}</span>
                        @if ($e->verified_at)
                            <span class="badge badge-ok"><x-icon name="circle-check" :size="12" />Confirmed</span>
                        @else
                            <span class="text-[12px] text-fg-3">Waiting for confirmation</span>
                            <form method="POST" action="{{ route('emails.resend', $e) }}">
                                @csrf
                                <x-btn size="sm" variant="quiet" type="submit">Resend link</x-btn>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('emails.destroy', $e) }}">
                            @csrf
                            @method('DELETE')
                            <x-btn size="sm" variant="quiet" icon="x" type="submit" aria-label="Remove {{ $e->email }}" title="Remove" />
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($emails->count() < \App\Services\UserEmailService::MAX)
            <form method="POST" action="{{ route('emails.store') }}" class="flex flex-col gap-1">
                @csrf
                <div class="flex items-center gap-2">
                    <input name="address" type="email" class="input max-w-[320px]" value="{{ old('address') }}" placeholder="name@example.com" aria-label="Add another email" required autocomplete="email" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>
                    <x-btn type="submit">Add email</x-btn>
                </div>
                @error('address')<p id="address-error" class="text-[12px] text-danger">{{ $message }}</p>@enderror
            </form>
        @endif
    </section>
</x-app-shell>
