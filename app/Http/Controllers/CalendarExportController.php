<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\IcsExportService;
use Illuminate\Http\Request;

/**
 * Module Email-to-task, xuất lịch (UC32, UC33). Phụ trách: Phát. Settings → Calendar export (xem, chép, tạo lại link) và
 * GET /calendar/{token}.ics cho ứng dụng lịch ngoài (không session, NFR12).
 */
class CalendarExportController extends Controller
{
    public function show(Request $request)
    {
        return view('email.calendar-export', ['url' => route('calendar.export', $request->user()->calendar_token)]);
    }

    /** UC32 3a: token mới ngẫu nhiên, link cũ trả 404 ngay. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['calendar_token' => User::newToken()])->save();

        return redirect()->route('calendar-export')->with('status', 'New link ready. Subscribe to it again in your calendar app.');
    }

    /** UC33: tài khoản bị khóa hay token cũ trả 404 như token không tồn tại. */
    public function feed(string $token, IcsExportService $ics)
    {
        $user = User::where('calendar_token', $token)->where('is_locked', false)->first() ?? abort(404);

        return response($ics->build($user), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="kairo.ics"',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
