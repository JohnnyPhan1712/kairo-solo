<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * 2026-11-26, Meeting bước 4: OAuth của Google (luồng mã cấp quyền, access_type=offline) để đọc bản chép lời Meet.
 * Không dùng Socialite: chỉ cần URL cho phép, đổi mã lấy token, gia hạn, thu hồi.
 */
class GoogleService
{
    const AUTH_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    const REVOKE_URL = 'https://oauth2.googleapis.com/revoke';

    const MEET_SCOPE = 'https://www.googleapis.com/auth/meetings.space.readonly';

    /** Gia hạn access token khi còn dưới số giây này. */
    const REFRESH_MARGIN = 60;

    public function redirectUri(): string
    {
        return config('services.google.redirect') ?: rtrim(config('app.url'), '/').'/google/callback';
    }

    public function authUrl(string $state): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email '.self::MEET_SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent', // luôn có refresh token, kể cả lần kết nối lại
            'state' => $state,
        ]);
    }

    /** Đổi mã cấp quyền lấy token, lưu kết nối của $user (ghi đè kết nối cũ). */
    public function connect(User $user, string $code): GoogleConnection
    {
        $res = $this->token(['code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri()]);
        if (! in_array(self::MEET_SCOPE, explode(' ', $res['scope'] ?? ''), true)) {
            $this->fail('Kairo needs permission to read your Google Meet transcripts. Connect again and keep that box ticked.');
        }
        if (empty($res['refresh_token'])) {
            $this->fail('Google did not give Kairo lasting access. Connect again.');
        }
        // id_token đến thẳng từ Google qua TLS: đọc email trong phần payload là đủ
        $claims = json_decode(base64_decode(strtr(explode('.', $res['id_token'] ?? '')[1] ?? '', '-_', '+/')), true) ?: [];

        $old = GoogleConnection::where('user_id', $user->id)->first();
        $old && $this->revoke($old->refresh_token); // kết nối lại: quyền cũ ở Google không còn dùng

        return GoogleConnection::updateOrCreate(['user_id' => $user->id], [
            'email' => mb_substr((string) ($claims['email'] ?? 'Google account'), 0, 255),
            'refresh_token' => $res['refresh_token'],
            'access_token' => $res['access_token'],
            'expires_at' => now()->addSeconds((int) ($res['expires_in'] ?? 0)),
            'needs_reconnect' => false,
        ]);
    }

    /**
     * Access token còn hạn (gia hạn khi cần). Chỉ khi Google trả invalid_grant (quyền bị thu hồi, hết hạn) mới đánh dấu cần kết nối
     * lại (ReconnectNeeded); mất mạng, 5xx, 429 thì ném RuntimeException và để lần sau thử lại.
     */
    public function accessToken(GoogleConnection $c): string
    {
        if ($c->access_token && $c->expires_at?->gt(now()->addSeconds(self::REFRESH_MARGIN))) {
            return $c->access_token;
        }
        try {
            $res = $this->post(['refresh_token' => $c->refresh_token, 'grant_type' => 'refresh_token']);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach Google. Kairo tries again later.', previous: $e);
        }
        if ($res->json('error') === 'invalid_grant') {
            $c->update(['needs_reconnect' => true, 'access_token' => null]);
            throw new ReconnectNeeded('Google access ended. Connect Google Meet again.');
        }
        if ($res->failed() || ! $res->json('access_token')) {
            throw new RuntimeException('Google could not renew access ('.($res->json('error') ?? $res->status()).'). Kairo tries again later.');
        }
        $c->update(['access_token' => $res->json('access_token'), 'expires_at' => now()->addSeconds((int) $res->json('expires_in', 0))]);

        return $res->json('access_token');
    }

    /** Ngắt kết nối: thu hồi ở Google (lỗi mạng thì vẫn xóa ở Kairo), rồi xóa token. */
    public function disconnect(GoogleConnection $c): void
    {
        $this->revoke($c->refresh_token);
        $c->delete();
    }

    private function revoke(string $token): void
    {
        try {
            Http::asForm()->timeout(10)->post(self::REVOKE_URL, ['token' => $token]);
        } catch (ConnectionException) {
            // Google không trả lời: token vẫn bị xóa ở Kairo, người dùng gỡ thêm ở myaccount.google.com nếu muốn
        }
    }

    /** Gọi endpoint token cho luồng kết nối; Google trả lỗi (mã sai, hết hạn) thì ValidationException. */
    private function token(array $params): array
    {
        try {
            $res = $this->post($params);
        } catch (ConnectionException) {
            $this->fail('Could not reach Google. Try again.');
        }
        if ($res->failed() || ! $res->json('access_token')) {
            $this->fail('Google refused the connection ('.($res->json('error') ?? $res->status()).'). Try again.');
        }

        return $res->json();
    }

    private function post(array $params): Response
    {
        return Http::asForm()->timeout(20)->post(self::TOKEN_URL, $params + [
            'client_id' => config('services.google.client_id'),
            'client_secret' => config('services.google.client_secret'),
        ]);
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['google' => $message]);
    }
}
