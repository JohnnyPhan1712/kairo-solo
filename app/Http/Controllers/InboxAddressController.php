<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\EmailToTaskService;
use Illuminate\Http\Request;

/**
 * Module Email-to-task (UC13.09). Phụ trách: Phát. Settings → Email forwarding: địa chỉ chung `x@` (gửi từ email chính hay email phụ
 * đã xác minh); địa chỉ có mã cho quy tắc tự chuyển tiếp, tạo lại được (2026-11-28). Địa chỉ dự án ở menu của dự án (2026-11-30).
 */
class InboxAddressController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('email.inbox-address', [
            'shared' => EmailToTaskService::shared(),
            'senders' => $user->emails()->whereNotNull('verified_at')->orderBy('id')->pluck('email')
                ->when($user->hasVerifiedEmail(), fn ($list) => $list->prepend($user->email)),
            'address' => EmailToTaskService::address($user),
        ]);
    }

    /** UC13.09 3a: token mới ngẫu nhiên, địa chỉ cũ thành địa chỉ lạ nên ngừng nhận việc ngay. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['inbox_token' => User::newToken()])->save();

        return back()->with('status', 'New address ready. The old one no longer adds tasks.');
    }
}
