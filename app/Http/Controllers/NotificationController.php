<?php

namespace App\Http\Controllers;

use App\Mail\NotificationMail;
use App\Services\ReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** Module Thông báo (UC34). Settings → Notifications: công tắc lưu ngay (BR36, BR37) và gửi email thử. */
class NotificationController extends Controller
{
    const SWITCHES = ['remind_day_before', 'remind_hour_before', 'remind_at_due', 'remind_overdue', 'daily_digest', 'mention_digest', 'notify_unblocked'];

    public function show(Request $request, ReminderService $reminders)
    {
        $user = $request->user();

        return view('notifications.settings', [
            'user' => $user,
            'settings' => [
                'due' => ['day' => $user->remind_day_before, 'hour' => $user->remind_hour_before, 'at' => $user->remind_at_due, 'overdue' => $user->remind_overdue],
                'daily' => $user->daily_digest,
                'mentions' => $user->mention_digest,
                'unblocked' => $user->notify_unblocked, // Đợt 16
            ],
            'example' => $reminders->example($user),
        ]);
    }

    /** UC34 bước 3: chỉ nhận các công tắc, gửi ô nào cập nhật ô đó. */
    public function update(Request $request)
    {
        $request->user()->update($request->validate(array_fill_keys(self::SWITCHES, 'sometimes|boolean')));

        return response()->json(['saved' => true]);
    }

    /** UC34 3a, 3b: email mẫu tới chính địa chỉ của người dùng; gửi lỗi thì báo không gửi được. */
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
