<?php

namespace App\Http\Controllers;

use App\Mail\NotificationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Module Thông báo (UC12.01). Settings → Notifications: công tắc lưu ngay (BR12.01, BR12.02) và gửi email thử. */
class NotificationController extends Controller
{
    // Đợt 26: thêm 4 loại email như Asana
    const SWITCHES = ['remind_week_before', 'remind_day_before', 'remind_hour_before', 'remind_at_due', 'daily_digest', 'mention_digest', 'notify_unblocked',
        'email_assigned', 'email_comments', 'email_completed', 'weekly_overdue', 'day_review', 'timesheet_reminder'];

    public function show(Request $request)
    {
        $user = $request->user();

        return view('notifications.settings', [
            'user' => $user,
            'settings' => array_combine(self::SWITCHES, array_map(fn ($k) => (bool) ($user->$k ?? true), self::SWITCHES)) + [
                'browser_notify' => (bool) $user->browser_notify, // Đợt 25
                'paused' => $user->notify_paused_until?->isFuture() ? $user->notify_paused_until->toIso8601String() : null,
                // Đợt 26: lịch Do not disturb như Asana
                'quiet_on' => (bool) $user->quiet_on,
                'quiet_from' => substr($user->quiet_from ?? '17:00', 0, 5),
                'quiet_to' => substr($user->quiet_to ?? '09:00', 0, 5),
                'quiet_days' => array_map('intval', $user->quiet_days ?? []),
                // 2026-11-30: ngày (ISO 1–7), giờ nhắc nộp timesheet
                'timesheet_remind_day' => $user->timesheet_remind_day ?? 5,
                'timesheet_remind_at' => substr($user->timesheet_remind_at ?? '16:00', 0, 5),
            ],
        ]);
    }

    /** UC12.01 bước 3: chỉ nhận các công tắc, gửi ô nào cập nhật ô đó. */
    public function update(Request $request)
    {
        // Đợt 25: thông báo trình duyệt; Pause notifications (Do not disturb) đến một lúc, null là bật lại
        $request->user()->update($request->validate(array_fill_keys(self::SWITCHES, 'sometimes|boolean') + [
            'browser_notify' => 'sometimes|boolean',
            'notify_paused_until' => 'sometimes|nullable|date|after:now',
            'quiet_on' => 'sometimes|boolean',
            'quiet_from' => 'sometimes|date_format:H:i',
            'quiet_to' => 'sometimes|date_format:H:i',
            'quiet_days' => 'sometimes|array|max:7',
            'quiet_days.*' => 'integer|between:0,6|distinct',
            'timesheet_remind_day' => 'sometimes|integer|between:1,7',
            'timesheet_remind_at' => 'sometimes|date_format:H:i',
        ]));

        return response()->json(['saved' => true]);
    }

    /** UC12.01 3a, 3b: email mẫu tới chính địa chỉ của người dùng; gửi lỗi thì báo không gửi được. */
    public function test(Request $request)
    {
        $user = $request->user();
        try {
            Mail::to($user)->send(new NotificationMail('test', 'Kairo test email', ['name' => $user->name]));
        } catch (\Throwable $e) {
            report($e);
            throw ValidationException::withMessages(['email' => "We couldn't send the test email. Try again in a minute."]);
        }

        return response()->json(['sent' => true]);
    }
}
