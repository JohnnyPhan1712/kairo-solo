<?php

namespace App\Http\Controllers;

use App\Services\MembershipService;
use Illuminate\Http\Request;

/**
 * UC39: trang nhận lời mời /invitations/{token}. Khách xem được; Join cần đăng nhập (đăng nhập, đăng ký xong quay lại đây).
 */
class InvitationController extends Controller
{
    public function __construct(private MembershipService $members) {}

    public function show(Request $request, string $token)
    {
        $check = $this->members->check($token, $request->user());
        if ($check['state'] === 'member') {
            return redirect()->route('projects.show', $check['project']); // UC39 2a
        }
        if ($check['state'] === 'guest') {
            $request->session()->put('url.intended', $request->fullUrl()); // UC39 1a: quay lại sau đăng nhập, đăng ký
        }

        return view('invitations.show', $check + [
            'members' => $check['project']?->members()->count() ?? 0,
        ]);
    }

    public function join(Request $request, string $token)
    {
        $project = route('projects.show', $this->members->accept($token, $request->user()), absolute: false);

        // UC39 5a: người mới chạy hướng dẫn lần đầu sau khi đã vào dự án, xong thì về dự án
        return redirect($request->user()->onboarded_at ? $project : route('onboarding', ['next' => $project], absolute: false));
    }
}
