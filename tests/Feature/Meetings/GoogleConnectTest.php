<?php

namespace Tests\Feature\Meetings;

use App\Models\GoogleConnection;
use App\Models\User;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 4: kết nối Google Meet bằng OAuth (state, phạm vi quyền, token mã hóa, gia hạn, thu hồi). */
class GoogleConnectTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://kairo.test', 'services.google.client_id' => 'cid.apps.googleusercontent.com', 'services.google.client_secret' => 'secret',
            'services.google.redirect' => null]);
        Http::preventStrayRequests();
        $this->me = User::factory()->create();
    }

    private function idToken(string $email): string
    {
        $b64 = fn (array $a) => rtrim(strtr(base64_encode(json_encode($a)), '+/', '-_'), '=');

        return $b64(['alg' => 'RS256']).'.'.$b64(['email' => $email]).'.sig';
    }

    private function tokenOk(?string $scope = null): array
    {
        return ['access_token' => 'at-1', 'refresh_token' => 'rt-1', 'expires_in' => 3599, 'id_token' => $this->idToken('huy@example.com'),
            'scope' => $scope ?? 'openid https://www.googleapis.com/auth/userinfo.email '.GoogleService::MEET_SCOPE];
    }

    public function test_connect_sends_to_google_with_state_and_offline_access(): void
    {
        $res = $this->actingAs($this->me)->get('/google/connect')->assertRedirect();
        $url = $res->headers->get('Location');
        parse_str(parse_url($url, PHP_URL_QUERY), $q);

        $this->assertStringStartsWith(GoogleService::AUTH_URL, $url);
        $this->assertSame(['cid.apps.googleusercontent.com', 'http://kairo.test/google/callback', 'offline', 'consent'], [$q['client_id'], $q['redirect_uri'], $q['access_type'], $q['prompt']]);
        $this->assertStringContainsString(GoogleService::MEET_SCOPE, $q['scope']);
        $this->assertSame(session('google_state'), $q['state']);
    }

    public function test_callback_saves_encrypted_tokens(): void
    {
        Http::fake([GoogleService::TOKEN_URL => Http::response($this->tokenOk())]);

        $this->actingAs($this->me)->withSession(['google_state' => 'abc'])->get('/google/callback?state=abc&code=the-code')
            ->assertRedirect('/my-tasks?view=meetings');

        $c = $this->me->googleConnection;
        $this->assertSame(['huy@example.com', 'rt-1', 'at-1', false], [$c->email, $c->refresh_token, $c->access_token, $c->needs_reconnect]);
        $this->assertStringNotContainsString('rt-1', DB::table('google_connections')->value('refresh_token'));
        Http::assertSent(fn (Request $r) => $r['code'] === 'the-code' && $r['redirect_uri'] === 'http://kairo.test/google/callback' && $r['client_secret'] === 'secret');
        $this->actingAs($this->me)->getJson('/meetings')->assertJsonPath('google', ['email' => 'huy@example.com', 'reconnect' => false]);
        $this->actingAs($this->me)->get('/settings/apps?partial=1')->assertSee('huy@example.com');
    }

    public function test_bad_state_cancel_and_missing_scope_do_not_connect(): void
    {
        Http::fake([GoogleService::TOKEN_URL => Http::response($this->tokenOk('openid email'))]);

        $this->actingAs($this->me)->withSession(['google_state' => 'abc'])->get('/google/callback?state=evil&code=x')->assertRedirect('/my-tasks?view=meetings');
        $this->actingAs($this->me)->withSession(['google_state' => 'abc'])->get('/google/callback?state=abc&error=access_denied')->assertRedirect('/my-tasks?view=meetings');
        Http::assertNothingSent();
        $this->actingAs($this->me)->withSession(['google_state' => 'abc'])->get('/google/callback?state=abc&code=x')
            ->assertRedirect('/my-tasks?view=meetings')->assertSessionHas('status.kind', 'error');

        $this->assertNull($this->me->fresh()->googleConnection);
        $this->actingAs($this->me)->getJson('/meetings')->assertJsonPath('google', null);
    }

    public function test_access_token_is_refreshed_and_a_revoked_grant_asks_to_reconnect(): void
    {
        $c = GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'a@b.c', 'refresh_token' => 'rt', 'access_token' => 'old', 'expires_at' => now()->subMinute()]);
        Http::fake([GoogleService::TOKEN_URL => Http::sequence()->push(['access_token' => 'new', 'expires_in' => 3600])->push(['error' => 'invalid_grant'], 400)]);
        $google = app(GoogleService::class);

        $this->assertSame('new', $google->accessToken($c));
        $this->assertSame('new', $google->accessToken($c->fresh())); // còn hạn: không gọi lại

        $c->update(['expires_at' => now()->subMinute()]);
        try {
            $google->accessToken($c);
            $this->fail('expected an error');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('Connect Google again', $e->getMessage());
        }
        $this->assertTrue($c->fresh()->needs_reconnect);
        $this->actingAs($this->me)->getJson('/meetings')->assertJsonPath('google.reconnect', true);
        Http::assertSentCount(2);
    }

    public function test_granted_scopes_are_stored_and_calendar_only_is_enough(): void
    {
        $cal = GoogleService::CALENDAR_LIST_SCOPE.' '.GoogleService::CALENDAR_READ_SCOPE;
        Http::fake([GoogleService::TOKEN_URL => Http::response($this->tokenOk('openid email '.$cal.' https://evil.example/scope'))]);

        $res = $this->actingAs($this->me)->get('/google/connect?back=apps');
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);
        $this->assertSame('true', $q['include_granted_scopes']);
        $this->assertStringContainsString(GoogleService::CALENDAR_WRITE_SCOPE, $q['scope']);

        $this->get('/google/callback?state='.$q['state'].'&code=x')->assertRedirect('/settings/apps');
        $c = $this->me->googleConnection;
        $this->assertSame($cal, $c->scopes); // chỉ giữ scope Kairo xin
        $this->assertTrue($c->allows(GoogleService::CALENDAR_READ_SCOPE));
        $this->assertFalse($c->allows(GoogleService::MEET_SCOPE));
        $this->get('/settings/apps?partial=1')->assertSee('Allow the rest');
    }

    public function test_back_only_goes_to_known_pages(): void
    {
        $this->actingAs($this->me)->get('/google/connect?back=https://evil.example');
        $this->assertSame('/my-tasks?view=meetings', session('google_back'));
    }

    public function test_reconnecting_the_same_account_keeps_the_grant_and_another_account_revokes_the_old_one(): void
    {
        GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'HUY@example.com', 'refresh_token' => 'rt-old']);
        Http::fake([GoogleService::TOKEN_URL => Http::response($this->tokenOk()), GoogleService::REVOKE_URL => Http::response([])]);

        app(GoogleService::class)->connect($this->me, 'x');
        Http::assertNotSent(fn (Request $r) => $r->url() === GoogleService::REVOKE_URL); // cùng tài khoản: thu hồi sẽ giết token mới

        $this->me->googleConnection->update(['email' => 'other@example.com', 'refresh_token' => 'rt-other']);
        app(GoogleService::class)->connect($this->me, 'y');
        Http::assertSent(fn (Request $r) => $r->url() === GoogleService::REVOKE_URL && $r['token'] === 'rt-other');
    }

    public function test_disconnect_revokes_and_deletes(): void
    {
        GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'a@b.c', 'refresh_token' => 'rt-9']);
        Http::fake([GoogleService::REVOKE_URL => Http::response([], 200)]);

        $this->actingAs($this->me)->from('/settings/apps')->delete('/google')->assertRedirect('/settings/apps');

        $this->assertNull($this->me->fresh()->googleConnection);
        Http::assertSent(fn (Request $r) => $r->url() === GoogleService::REVOKE_URL && $r['token'] === 'rt-9');
    }
}
