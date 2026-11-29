<?php

namespace Tests\Feature\Documents;

use App\Models\GoogleConnection;
use App\Models\User;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2026-11-29, gắn tệp Google Drive: xin riêng quyền `drive.file`, token ngắn hạn cho Picker, quay về đúng trang. */
class GoogleDriveTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://kairo.test', 'services.google.client_id' => 'cid', 'services.google.client_secret' => 'secret',
            'services.google.api_key' => 'api-key', 'services.google.app_id' => '123456']);
        Http::preventStrayRequests();
        $this->me = User::factory()->create();
    }

    private function connection(string $scopes, array $extra = []): GoogleConnection
    {
        return GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'a@b.c', 'refresh_token' => 'rt-secret', 'access_token' => 'at-live',
            'expires_at' => now()->addHour(), 'scopes' => $scopes, ...$extra]);
    }

    public function test_token_route_asks_to_connect_until_drive_is_allowed(): void
    {
        $res = $this->actingAs($this->me)->getJson('/google/drive-token?return='.urlencode('/projects/3?task=9'))->assertStatus(409);
        $this->assertSame('/google/connect?drive=1&return='.urlencode('/projects/3?task=9'), $res->json('connect'));

        $this->connection(GoogleService::MEET_SCOPE);
        $this->getJson('/google/drive-token')->assertStatus(409);

        $this->me->googleConnection->update(['scopes' => GoogleService::MEET_SCOPE.' '.GoogleService::DRIVE_SCOPE, 'needs_reconnect' => true]);
        $this->getJson('/google/drive-token')->assertStatus(409);
    }

    public function test_token_route_gives_a_short_token_never_the_refresh_token(): void
    {
        $this->connection(GoogleService::DRIVE_SCOPE);

        $res = $this->actingAs($this->me)->getJson('/google/drive-token')->assertOk()
            ->assertExactJson(['token' => 'at-live', 'apiKey' => 'api-key', 'appId' => '123456']);
        $this->assertStringNotContainsString('rt-secret', $res->getContent());
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
    }

    public function test_token_route_reports_a_missing_api_key_and_needs_login(): void
    {
        $this->getJson('/google/drive-token')->assertUnauthorized();
        config(['services.google.api_key' => null]);
        $this->actingAs($this->me)->getJson('/google/drive-token')->assertStatus(503);
    }

    public function test_drive_connect_asks_only_for_drive_and_returns_to_the_page(): void
    {
        $res = $this->actingAs($this->me)->get('/google/connect?drive=1&return='.urlencode('/my-tasks?view=documents'));
        parse_str(parse_url($res->headers->get('Location'), PHP_URL_QUERY), $q);

        $this->assertSame('openid email '.GoogleService::DRIVE_SCOPE, $q['scope']);
        $this->assertSame('true', $q['include_granted_scopes']);
        $this->assertSame('/my-tasks?view=documents', session('google_back'));

        Http::fake([GoogleService::TOKEN_URL => Http::response(['access_token' => 'at', 'refresh_token' => 'rt', 'expires_in' => 3599,
            'id_token' => 'x.'.rtrim(strtr(base64_encode(json_encode(['email' => 'a@b.c'])), '+/', '-_'), '=').'.s', 'scope' => 'openid email '.GoogleService::DRIVE_SCOPE])]);
        $this->get('/google/callback?state='.$q['state'].'&code=c')->assertRedirect('/my-tasks?view=documents')->assertSessionMissing('status.kind');

        $this->assertTrue($this->me->fresh()->googleConnection->allows(GoogleService::DRIVE_SCOPE));
        $this->get('/settings/apps?partial=1')->assertSee('✓ Google Drive', false);
    }

    public function test_return_outside_the_site_falls_back(): void
    {
        foreach (['https://evil.example', '//evil.example', '/\\evil.example', 'evil', "/a\nb"] as $bad) { // "/x\n": TrimStrings đã cắt thành "/x"
            $this->actingAs($this->me)->get('/google/connect?drive=1&return='.urlencode($bad));
            $this->assertSame('/my-tasks?view=meetings', session('google_back'), $bad);
        }
    }

    public function test_odd_return_values_are_ignored(): void
    {
        $this->actingAs($this->me)->getJson('/google/drive-token?return[]=x')->assertStatus(409)->assertJsonPath('connect', '/google/connect?drive=1&return=%2F');
        $this->get('/google/connect?drive=1&return[]=x')->assertRedirect();
        $this->get('/google/connect?drive=1&return=/google/drive-token'); // tránh vòng lặp xin quyền
        $this->assertSame('/my-tasks?view=meetings', session('google_back'));
    }

    public function test_expired_token_is_refreshed_and_a_revoked_grant_asks_to_connect(): void
    {
        $c = $this->connection(GoogleService::DRIVE_SCOPE, ['expires_at' => now()->subMinute()]);
        Http::fake([GoogleService::TOKEN_URL => Http::sequence()->push(['access_token' => 'at-new', 'expires_in' => 3600])->push(['error' => 'invalid_grant'], 400)]);

        $this->actingAs($this->me)->getJson('/google/drive-token')->assertOk()->assertJsonPath('token', 'at-new');
        $c->fresh()->update(['expires_at' => now()->subMinute()]);
        $this->getJson('/google/drive-token')->assertStatus(409);
        $this->assertTrue($c->fresh()->needs_reconnect);
    }

    public function test_drive_line_does_not_count_as_missing(): void
    {
        $this->connection(implode(' ', GoogleService::SCOPES));

        $this->actingAs($this->me)->get('/settings/apps?partial=1')->assertSee('– Google Drive', false)->assertDontSee('Allow the rest');
    }
}
