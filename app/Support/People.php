<?php

namespace App\Support;

use App\Http\Controllers\ProfileController;
use App\Models\User;

/**
 * Đợt 25: dữ liệu chung của mỗi trang (<x-app-shell>): tùy chọn của mình (Settings › Display, Notifications, Out of office)
 * và người cùng dự án theo tên (hovercard: email, About me; Out of office: các khoảng nghỉ chưa qua để báo khi giao việc).
 * Avatar trong giao diện chỉ có nhãn, nên khóa là nhãn (như people của MyTasksService).
 */
class People
{
    public static function prefs(User $u): array
    {
        return [
            'meId' => $u->id,
            'me' => $u->name,
            'timezone' => $u->timezone, // Đợt 26: trình duyệt khác thì modules/account.js tự cập nhật
            'weekStart' => (int) ($u->week_start ?? 1), // model mới tạo chưa nạp mặc định của DB
            'toastSeconds' => $u->toast_seconds,
            'compact' => (bool) $u->compact,
            'rowNumbers' => (bool) $u->row_numbers,
            'browserNotify' => (bool) $u->browser_notify,
            'timeTracking' => (bool) $u->time_tracking, // 2026-11-30: Time tracking của My tasks (BR07.01)
            'away' => ProfileController::awayOf($u),
        ];
    }

    public static function of(User $u): array
    {
        $today = now($u->timezone)->toDateString();
        $ids = $u->projects()->pluck('projects.id');
        $people = User::query()
            ->where(fn ($q) => $q->whereKey($u->id)->orWhereHas('memberships', fn ($m) => $m->whereIn('project_id', $ids)))
            ->with(['awayRanges' => fn ($q) => $q->where('end_date', '>=', $today)])
            ->get(['id', 'name', 'email', 'about', 'created_at']);

        $labels = self::labels($people); // rà soát L4: trùng tên thì khóa kèm email, không đè nhau

        return $people->mapWithKeys(fn (User $p) => [$labels[$p->id] => [
            'email' => $p->email,
            'about' => $p->about,
            'away' => $p->awayRanges->map(fn ($r) => [$r->start_date->toDateString(), $r->end_date->toDateString()])->values()->all(),
        ]])->all();
    }

    /** Nhãn duy nhất trong trang (id → nhãn): tên, trùng tên thì "Tên (email)". */
    public static function labels($users): array
    {
        $users = $users->unique('id');
        $dupes = $users->countBy('name')->filter(fn ($n) => $n > 1);

        return $users->mapWithKeys(fn ($u) => [$u->id => isset($dupes[$u->name]) ? "$u->name ($u->email)" : $u->name])->all();
    }
}
