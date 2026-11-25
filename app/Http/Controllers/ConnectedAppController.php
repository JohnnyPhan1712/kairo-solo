<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Passport\Token;

/** MCP (2026-11-25): Settings › Apps, ứng dụng (Claude...) đã được Cho phép truy cập Kairo qua OAuth; Ngắt kết nối thu hồi ngay. */
class ConnectedAppController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $active = $this->active($user)->distinct()->pluck('client_id');
        // Chìa khóa sống 1 giờ, mỗi lần gia hạn tạo chìa mới: chìa mới nhất là lần dùng cuối (lệch tối đa 1 giờ)
        // shortcut: ngày kết nối là chìa đầu tiên còn trong bảng, kể cả lần kết nối trước đã ngắt; đúng hơn thì lưu riêng ngày Cho phép
        $apps = Token::with('client:id,name')->where('user_id', $user->id)->whereIn('client_id', $active)
            ->selectRaw('client_id, MIN(created_at) AS connected_at, MAX(created_at) AS used_at')->groupBy('client_id')->get()
            ->sortByDesc('used_at')->values();

        return view('account.apps', ['apps' => $apps, 'tz' => $user->timezone]);
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        $ids = $this->active($request->user())->where('client_id', $client)->pluck('id');
        abort_if($ids->isEmpty(), 404);
        DB::transaction(function () use ($request, $client) {
            $all = Token::where('user_id', $request->user()->id)->where('client_id', $client);
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', (clone $all)->select('id'))->update(['revoked' => true]);
            $all->update(['revoked' => true]); // auth:api tra cột revoked mỗi request nên mất quyền ngay
            DB::table('oauth_auth_codes')->where('user_id', $request->user()->id)->where('client_id', $client)->update(['revoked' => true]); // mã vừa cấp chưa đổi lấy chìa
        });

        return back()->with('status', 'App disconnected');
    }

    /** Chìa còn dùng được: chưa hết hạn, hoặc còn refresh token để gia hạn. */
    private function active(User $user)
    {
        return Token::where('user_id', $user->id)->where('revoked', false)->where(fn ($q) => $q->where('expires_at', '>', now())
            ->orWhereExists(fn ($r) => $r->from('oauth_refresh_tokens')->whereColumn('access_token_id', 'oauth_access_tokens.id')
                ->where('revoked', false)->where('expires_at', '>', now())));
    }
}
