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
        <x-field label="Email" for="p-email" :error="$errors->first('email')">
            <input id="p-email" name="email" class="input" type="email" value="{{ old('email', $user->email) }}" required autocomplete="email" @error('email') aria-invalid="true" @enderror>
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
</x-app-shell>
