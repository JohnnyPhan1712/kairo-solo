<?php

namespace App\Http\Controllers;

use App\Models\UserEmail;
use App\Services\UserEmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Settings › Account › Manage emails (Email forwarding kiểu Asana, 2026-11-28): thêm, gửi lại link, xóa, xác minh email phụ. */
class UserEmailController extends Controller
{
    public function __construct(private UserEmailService $emails) {}

    public function store(Request $request): RedirectResponse
    {
        $row = $this->emails->add($request->user(), (string) $request->input('address'));

        return back()->with('status', "Check {$row->email} for a link to confirm it");
    }

    public function resend(Request $request, UserEmail $userEmail): RedirectResponse
    {
        $this->emails->resend($this->mine($request, $userEmail));

        return back()->with('status', 'Link sent again');
    }

    public function destroy(Request $request, UserEmail $userEmail): RedirectResponse
    {
        $this->mine($request, $userEmail)->delete();

        return back()->with('status', 'Email removed');
    }

    /** Link trong thư: chữ ký 24 giờ chứng minh có hộp thư đó, đăng nhập đúng người chứng minh là của tài khoản này. */
    public function verify(Request $request, UserEmail $userEmail): RedirectResponse
    {
        $ok = $this->emails->verify($this->mine($request, $userEmail));

        return redirect()->route('settings.account')
            ->with('status', $ok ? "{$userEmail->email} is confirmed" : 'This email now belongs to another Kairo account');
    }

    private function mine(Request $request, UserEmail $row): UserEmail
    {
        abort_unless($row->user_id === $request->user()->id, 404);

        return $row;
    }
}
