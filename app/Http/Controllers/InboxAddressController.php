<?php

namespace App\Http\Controllers;

use App\Models\ProjectMember;
use App\Models\User;
use App\Services\EmailToTaskService;
use Illuminate\Http\Request;

/**
 * Module Email-to-task, xuất lịch (UC32). Phụ trách: Phát. Settings → Inbox address: xem, chép, tạo lại địa chỉ nhận email;
 * địa chỉ của từng dự án mình Biên tập được (chốt 2026-11-04).
 */
class InboxAddressController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('email.inbox-address', [
            'address' => EmailToTaskService::address($user),
            'projects' => $user->projects()->whereNull('archived_at')
                ->wherePivotIn('role', [ProjectMember::OWNER, ProjectMember::EDITOR])->orderBy('name')->get()
                ->map(fn ($p) => ['name' => $p->name, 'address' => EmailToTaskService::address($user, $p)]),
            'emails' => $user->inboundEmails()->with('task.project')->latest('received_at')->latest('id')->limit(10)->get(),
            'tz' => $user->timezone,
        ]);
    }

    /** UC32 3a: token mới ngẫu nhiên, địa chỉ cũ thành địa chỉ lạ nên ngừng nhận việc ngay. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['inbox_token' => User::newToken()])->save();

        return redirect()->route('inbox-address')->with('status', 'New address ready. The old one no longer adds tasks.');
    }
}
