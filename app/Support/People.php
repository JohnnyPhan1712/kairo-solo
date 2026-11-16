<?php

namespace App\Support;

use App\Http\Controllers\ProfileController;
use App\Models\User;

/**
 * Đợt 25: dữ liệu chung của mỗi trang (<x-app-shell>): tùy chọn của mình (Settings › Display, Notifications, Out of office)
 * và người cùng dự án theo tên (hovercard: email, About me; Out of office: các khoảng nghỉ chưa qua để báo khi giao việc).
 * Avatar trong giao diện chỉ có tên, nên khóa là tên.
 */
class People
{
    public static function prefs(User $u): array
    {
        return [
            'me' => $u->name,
            'timezone' => $u->timezone, // Đợt 26: trình duyệt khác thì modules/account.js tự cập nhật
            'weekStart' => (int) ($u->week_start ?? 1), // model mới tạo chưa nạp mặc định của DB
            'toastSeconds' => $u->toast_seconds,
            'compact' => (bool) $u->compact,
            'rowNumbers' => (bool) $u->row_numbers,
            'browserNotify' => (bool) $u->browser_notify,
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

        return $people->mapWithKeys(fn (User $p) => [$p->name => [
            'email' => $p->email,
            'about' => $p->about,
            'away' => $p->awayRanges->map(fn ($r) => [$r->start_date->toDateString(), $r->end_date->toDateString()])->values()->all(),
        ]])->all();
    }
}
