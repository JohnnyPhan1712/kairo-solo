<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * Module Email-to-task, xuất lịch (UC29). Phụ trách: Phát. Settings → Inbox address: xem, chép, tạo lại địa chỉ nhận email.
 */
class InboxAddressController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();

        return view('email.inbox-address', [
            'address' => $user->inbox_token.'@'.config('services.inbound_email.domain'),
            'emails' => $user->inboundEmails()->latest('received_at')->latest('id')->limit(10)->get(),
            'tz' => $user->timezone,
        ]);
    }

    /** UC29 3a: token mới ngẫu nhiên, địa chỉ cũ thành địa chỉ lạ nên ngừng nhận việc ngay. */
    public function regenerate(Request $request)
    {
        $request->user()->forceFill(['inbox_token' => User::newToken()])->save();

        return redirect()->route('inbox-address')->with('status', 'New address ready. The old one no longer adds tasks.');
    }
}
