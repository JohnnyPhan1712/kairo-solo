<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Laravel\Passport\Token;

/**
 * MCP (2026-11-25): Settings › Integrations, ứng dụng (Claude...) đã được Cho phép truy cập Kairo qua OAuth; Ngắt kết nối thu hồi ngay.
 * Không có Policy: mọi truy vấn lọc theo user_id của người đăng nhập.
 */
class ConnectedAppController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        // Chìa khóa sống 1 giờ, mỗi lần gia hạn tạo chìa mới: chìa mới nhất là lần dùng cuối (lệch tối đa 1 giờ)
        // shortcut: ngày kết nối là chìa đầu tiên còn trong bảng, kể cả lần kết nối trước đã ngắt; đúng hơn thì lưu riêng ngày Cho phép
        $apps = Token::with('client:id,name')->where('user_id', $user->id)->whereIn('client_id', $this->active($user)->select('client_id'))
            ->selectRaw('client_id, MIN(created_at) AS connected_at, MAX(created_at) AS used_at')->groupBy('client_id')->get()
            ->map(fn ($t) => [
                'id' => $t->client_id,
                'name' => $t->client?->name ?? 'Unknown app',
                'connected' => Carbon::parse($t->connected_at, 'UTC')->tz($user->timezone)->format('M j, Y'), // cột lưu UTC
                'used' => Carbon::parse($t->used_at, 'UTC'),
            ])->sortByDesc('used')->values();

        return view('account.apps', ['apps' => $apps, 'google' => $user->googleConnection]);
    }

    public function destroy(Request $request, string $client): RedirectResponse
    {
        $userId = $request->user()->id;
        abort_unless($this->active($request->user())->where('client_id', $client)->exists(), 404);
        DB::transaction(function () use ($userId, $client): void {
            $all = Token::where('user_id', $userId)->where('client_id', $client);
            DB::table('oauth_refresh_tokens')->whereIn('access_token_id', (clone $all)->select('id'))->update(['revoked' => true]);
            $all->update(['revoked' => true]); // auth:api tra cột revoked mỗi request nên mất quyền ngay
            DB::table('oauth_auth_codes')->where('user_id', $userId)->where('client_id', $client)->update(['revoked' => true]); // mã vừa cấp chưa đổi lấy chìa
        });

        return back()->with('status', 'App disconnected');
    }

    /** Chìa còn dùng được: chưa hết hạn, hoặc còn refresh token để gia hạn. */
    private function active(User $user): Builder
    {
        return Token::where('user_id', $user->id)->where('revoked', false)->where(fn ($q) => $q->where('expires_at', '>', now())
            ->orWhereExists(fn ($r) => $r->from('oauth_refresh_tokens')->whereColumn('access_token_id', 'oauth_access_tokens.id')
                ->where('revoked', false)->where('expires_at', '>', now())));
    }
}
