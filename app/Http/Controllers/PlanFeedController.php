<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\PlanFeedService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;

/**
 * Link iCal của lịch kế hoạch (BR34, 2026-11-29). Settings › Apps tạo hoặc đổi link (link cũ hết hiệu lực ngay);
 * GET /ical/{user}/{token}.ics cho ứng dụng lịch ngoài, không session (NFR12).
 */
class PlanFeedController extends Controller
{
    public function regenerate(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['calendar_token' => User::newToken()])->save();

        return redirect()->route('settings.apps')->with('status', 'New link ready. Copy it into your calendar app.');
    }

    /** Sai token, chưa tạo link, tài khoản bị khóa: đều 404 như không tồn tại. */
    public function feed(int $user, string $token, PlanFeedService $feed): Response
    {
        $owner = User::where('is_locked', false)->find($user) ?? abort(404);
        // Giải mã giá trị gốc (cột dùng cast encrypted = Crypt::encryptString) để bắt lỗi giải mã rõ ràng
        $raw = (string) $owner->getRawOriginal('calendar_token');
        try {
            $stored = $raw === '' ? '' : Crypt::decryptString($raw);
        } catch (DecryptException) {
            abort(404); // APP_KEY đổi: link cũ không đọc được nữa, người dùng tạo link mới
        }
        abort_unless($stored !== '' && hash_equals($stored, $token), 404);

        return response($feed->build($owner), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="kairo-plan.ics"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
