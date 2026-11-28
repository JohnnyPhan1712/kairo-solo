<?php

namespace App\Http\Controllers;

use App\Models\ProjectMember;
use App\Models\User;
use App\Services\EmailToTaskService;
use Illuminate\Http\Request;

/**
 * Module Email-to-task (UC32). Phụ trách: Phát. Settings → Inbox address: địa chỉ chung `x@` (gửi từ email chính hay email phụ
 * đã xác minh) và của từng dự án mình Biên tập được `x+p{id}@`; địa chỉ có mã cho quy tắc tự chuyển tiếp, tạo lại được (2026-11-28).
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
            'projects' => $user->projects()->whereNull('archived_at')
                ->wherePivotIn('role', [ProjectMember::OWNER, ProjectMember::EDITOR])->orderBy('name')->get()
                ->map(fn ($p) => ['name' => $p->name, 'address' => EmailToTaskService::shared($p)]),
            'emails' => $user->inboundEmails()->with('task.project')->latest('received_at')->latest('id')->limit(10)->get(),
            'tz' => $user->timezone,
        ]);
    }

    /** UC32 3a: token mới ngẫu nhiên, địa chỉ cũ thành địa chỉ lạ nên ngừng nhận việc ngay. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['inbox_token' => User::newToken()])->save();

        return back()->with('status', 'New address ready. The old one no longer adds tasks.');
    }
}
