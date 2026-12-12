<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Http\Requests\ScheduleUpdateRequest;
use App\Services\SyncService;
use App\Services\TimerService;
use App\Support\TimeZones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Module Tài khoản (UC01.03): hồ sơ, mật khẩu, múi giờ, giờ làm việc từng ngày. Đợt 25: các mục của hộp Settings
 * (Profile, Account, Display) và Out of office; lưu xong quay lại trang trước (là phần thân hộp khi gửi từ hộp).
 */
class ProfileController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function update(ProfileUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated()); // email không sửa ở đây (Q13)

        // 2026-11-29: hộp Settings lưu khi rời ô như Asana (JSON, không vẽ lại phần thân)
        return $request->wantsJson() ? response()->json(['saved' => true, 'name' => $user->name, 'about' => $user->about]) : back()->with('status', 'Profile saved');
    }

    /** Settings › Schedule (Đợt 26): giờ làm việc từng ngày và giờ nghỉ trưa, chỉ phục vụ Schedule/Planner. */
    public function schedule(Request $request): View
    {
        return view('account.schedule', [
            'user' => $request->user(),
            'hours' => $request->user()->workingHours->keyBy('weekday'),
        ]);
    }

    public function saveSchedule(ScheduleUpdateRequest $request): RedirectResponse|JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($user, $data) {
            $user->workingHours()->delete();
            $user->workingHours()->createMany(collect($data['hours'] ?? [])
                ->map(fn ($h, $weekday) => ['weekday' => $weekday, 'start_time' => $h['start'], 'end_time' => $h['end']])
                ->values()->all());
            if (array_key_exists('lunch', $data)) {
                $user->update(['lunch_from' => $data['lunch']['start'] ?? null, 'lunch_to' => $data['lunch']['end'] ?? null]);
            }
        });
        app(SyncService::class)->touch(["user:$user->id", "schedule:$user->id"]);

        if ($request->wantsJson()) {
            $fresh = $user->fresh('workingHours');
            $dayHours = $fresh->dayHours();

            return response()->json([
                'saved' => true,
                'hours' => collect(range(0, 6))->mapWithKeys(fn ($d) => [$d => $dayHours[$d] ?? null])->all(),
                'lunch' => $fresh->lunch_from ? [substr($fresh->lunch_from, 0, 5), substr($fresh->lunch_to, 0, 5)] : null,
            ]);
        }

        return back()->with('status', 'Working hours saved');
    }

    /** Settings › Account: Manage emails (email phụ, 2026-11-29 dời từ Profile như Asana), đổi mật khẩu, đăng xuất ở nơi khác. */
    public function account(Request $request): View
    {
        return view('account.account', ['user' => $request->user(), 'emails' => $request->user()->emails()->orderBy('id')->get()]);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ], ['current_password.current_password' => 'The current password is incorrect.']);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password changed');
    }

    /** Như "Log out other sessions" của Asana: cần mật khẩu; trình duyệt này vẫn đăng nhập. */
    public function logoutOthers(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('logout', ['password' => ['required', 'current_password']], ['password.current_password' => 'The password is incorrect.']);
        Auth::logoutOtherDevices($data['password']);

        return back()->with('status', 'Logged out of every other session');
    }

    /** Settings › Display: ngày đầu tuần, thời gian toast, compact, số dòng; Đợt 26: múi giờ do trình duyệt tự gửi. */
    public function display(Request $request): View
    {
        return view('account.display', ['user' => $request->user()]);
    }

    public function saveDisplay(Request $request, TimerService $timers)
    {
        if ($request->user()->time_tracking && $request->has('time_tracking') && ! $request->boolean('time_tracking')) {
            $timers->stop($request->user()); // tắt Time tracking của My tasks: lưu giờ đồng hồ đang đếm trước khi mất quyền ghi
        }
        if ($request->has('timezone')) {
            $request->merge(['timezone' => TimeZones::canonical($request->input('timezone'))]); // tên cũ -> chuẩn trước khi kiểm (PHP Linux không nhận Asia/Saigon)
        }
        $request->user()->update($request->validate([
            'week_start' => ['sometimes', 'in:0,1'],
            'toast_seconds' => ['sometimes', 'nullable', 'in:5,10,20'],
            'compact' => ['sometimes', 'boolean'],
            'row_numbers' => ['sometimes', 'boolean'],
            'time_tracking' => ['sometimes', 'boolean'], // 2026-11-30: công tắc ở Options của My tasks
            'timezone' => ['sometimes', 'timezone:all_with_bc'],
        ]));

        return response()->json(['saved' => true]);
    }

    /** Settings › Navigation (Đợt 26) */
    public function navigation(Request $request): View
    {
        return view('account.navigation', ['items' => $request->user()->navItems()]);
    }

    public function saveNavigation(Request $request)
    {
        $keys = array_keys($request->user()->navItems());
        $data = $request->validate([
            'nav' => ['required', 'array', 'size:'.count($keys)],
            'nav.*.key' => ['required', 'string', 'distinct', Rule::in($keys)],
            'nav.*.on' => ['required', 'boolean'],
        ]);
        $request->user()->update(['nav' => array_map(fn ($r) => ['key' => $r['key'], 'on' => (bool) $r['on']], $data['nav'])]);

        return response()->json(['ok' => true]);
    }

    /** Set out of office (Đợt 25): thay cả danh sách khoảng nghỉ và lựa chọn dừng email khi nghỉ. */
    public function away(Request $request)
    {
        $data = $request->validate([
            'ranges' => ['present', 'array', 'max:20'],
            'ranges.*.start' => ['required', 'date_format:Y-m-d'],
            'ranges.*.end' => ['required', 'date_format:Y-m-d', 'after_or_equal:ranges.*.start'],
            'pause' => ['required', 'boolean'],
        ], ['ranges.*.end.after_or_equal' => 'The last day can’t be before the first day.']);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            $user->update(['away_pause' => $data['pause']]);
            $user->awayRanges()->delete();
            $user->awayRanges()->createMany(array_map(fn ($r) => ['start_date' => $r['start'], 'end_date' => $r['end']], $data['ranges']));
        });
        app(SyncService::class)->touchUserProjects($user->id);

        return response()->json(self::awayOf($user->fresh()));
    }

    /** Dữ liệu Out of office cho giao diện: các khoảng (cũ đến mới), đang nghỉ đến ngày nào. */
    public static function awayOf($user): array
    {
        $now = $user->awayOn();

        return ['ranges' => $user->awayRanges->map(fn ($r) => ['start' => $r->start_date->toDateString(), 'end' => $r->end_date->toDateString()])->values()->all(),
            'pause' => (bool) ($user->away_pause ?? true), 'until' => $now?->end_date->toDateString()];
    }
}
