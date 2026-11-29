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

    /** 2026-11-27, Google Calendar: danh sách lịch, đọc sự kiện (chiều vào), ghi Due lên lịch chính (chiều ra). */
    const CALENDAR_LIST_SCOPE = 'https://www.googleapis.com/auth/calendar.calendarlist.readonly';

    const CALENDAR_READ_SCOPE = 'https://www.googleapis.com/auth/calendar.events.readonly';

    const CALENDAR_WRITE_SCOPE = 'https://www.googleapis.com/auth/calendar.events.owned';

    const SCOPES = [self::MEET_SCOPE, self::CALENDAR_LIST_SCOPE, self::CALENDAR_READ_SCOPE, self::CALENDAR_WRITE_SCOPE];

    /**
     * 2026-11-29: gắn tệp Google Drive bằng Picker. Chỉ tệp người dùng tự chọn (không phải qua xác minh app của Google);
     * không nằm trong SCOPES: chỉ xin khi người dùng bấm Google Drive lần đầu (như Asana).
     */
    const DRIVE_SCOPE = 'https://www.googleapis.com/auth/drive.file';

    /** Mọi quyền Kairo biết: Google trả về cả quyền đã cấp trước (include_granted_scopes). */
    const KNOWN_SCOPES = [...self::SCOPES, self::DRIVE_SCOPE];

    /** Gia hạn access token khi còn dưới số giây này. */
    const REFRESH_MARGIN = 60;

    public function redirectUri(): string
    {
        return config('services.google.redirect') ?: rtrim(config('app.url'), '/').'/google/callback';
    }

    /** @param  list<string>  $scopes  quyền xin lần này (Drive xin riêng, quyền đã cấp vẫn giữ) */
    public function authUrl(string $state, array $scopes = self::SCOPES): string
    {
        return self::AUTH_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email '.implode(' ', $scopes),
            'access_type' => 'offline',
            'include_granted_scopes' => 'true', // cấp thêm quyền giữ các quyền đã cấp
            'prompt' => 'consent', // luôn có refresh token, kể cả lần kết nối lại
            'state' => $state,
        ]);
    }

    /**
     * Đổi mã cấp quyền lấy token, lưu kết nối của $user (ghi đè kết nối cũ). Google cho bỏ tick từng quyền: cần ít nhất quyền
     * Meet, quyền đọc lịch hoặc quyền Drive; quyền được cấp lưu ở `scopes`, mỗi tính năng tự kiểm (GoogleConnection::allows).
     */
    public function connect(User $user, string $code): GoogleConnection
    {
        $res = $this->token(['code' => $code, 'grant_type' => 'authorization_code', 'redirect_uri' => $this->redirectUri()]);
        $granted = array_values(array_intersect(self::KNOWN_SCOPES, explode(' ', $res['scope'] ?? '')));
        if (! array_intersect([self::MEET_SCOPE, self::CALENDAR_READ_SCOPE, self::DRIVE_SCOPE], $granted)) {
            $this->fail('Kairo needs at least one of the permissions you were asked for. Connect again and keep the boxes ticked.');
        }
        if (empty($res['refresh_token'])) {
            $this->fail('Google did not give Kairo lasting access. Connect again.');
        }
        // id_token đến thẳng từ Google qua TLS: đọc email trong phần payload là đủ
        $claims = json_decode(base64_decode(strtr(explode('.', $res['id_token'] ?? '')[1] ?? '', '-_', '+/')), true) ?: [];

        $email = mb_substr((string) ($claims['email'] ?? 'Google account'), 0, 255);

        $old = GoogleConnection::where('user_id', $user->id)->first();
        // Đổi sang tài khoản Google khác: thu hồi quyền của tài khoản cũ. Cùng tài khoản thì không: token mới thuộc cùng một lần
        // cho phép, thu hồi token cũ sẽ thu hồi luôn token mới
        if ($old && mb_strtolower($old->email) !== mb_strtolower($email)) {
            $this->clearCalendar($old, $user);
            $this->revoke($old->refresh_token);
        }
        $keepPush = $old && $old->push_calendar && in_array(self::CALENDAR_WRITE_SCOPE, $granted, true) && mb_strtolower($old->email) === mb_strtolower($email);

        return GoogleConnection::updateOrCreate(['user_id' => $user->id], [
            'email' => $email,
            'scopes' => implode(' ', $granted),
            'push_calendar' => $keepPush,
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
            throw new ReconnectNeeded('Google access ended. Connect Google again in Settings › Integrations.');
        }
        if ($res->failed() || ! $res->json('access_token')) {
            throw new RuntimeException('Google could not renew access ('.($res->json('error') ?? $res->status()).'). Kairo tries again later.');
        }
        $c->update(['access_token' => $res->json('access_token'), 'expires_at' => now()->addSeconds((int) $res->json('expires_in', 0))]);

        return $res->json('access_token');
    }

    /** Đổi tài khoản Google: xóa sự kiện Kairo đã ghi trên lịch của tài khoản cũ (lỗi thì bỏ qua: tài khoản cũ sắp bị thu hồi). */
    private function clearCalendar(GoogleConnection $old, User $user): void
    {
        if (! $old->push_calendar) {
            return;
        }
        $old->update(['push_calendar' => false]);
        try {
            app(GoogleCalendarPushService::class)->reconcile($user);
        } catch (RuntimeException) {
        }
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
