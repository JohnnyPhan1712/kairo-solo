<?php

namespace Tests\Feature\Mcp;

use Laravel\Passport\Client;
use Laravel\Passport\Passport;

/** Bước 7–8: OAuth cho MCP (khám phá, tự đăng ký, màn Cho phép) và giới hạn lượt gọi. */
class McpOAuthTest extends McpTestCase
{
    private function register(string $redirect = 'https://claude.ai/api/mcp/auth_callback')
    {
        return $this->postJson('/oauth/register', ['client_name' => 'Claude', 'redirect_uris' => [$redirect]]);
    }

    public function test_discovery_endpoints_are_public(): void
    {
        $this->getJson('/.well-known/oauth-protected-resource')->assertOk()->assertJsonPath('authorization_servers.0', url('/'));
        $this->getJson('/.well-known/oauth-authorization-server')->assertOk()
            ->assertJsonPath('registration_endpoint', url('/oauth/register'))
            ->assertJsonPath('code_challenge_methods_supported', ['S256']);
        // Claude gặp 401 thì đọc header này để tìm máy chủ OAuth
        $this->postJson('/mcp', [])->assertUnauthorized()->assertHeader('WWW-Authenticate');
    }

    public function test_registration_only_allows_claude_and_localhost_redirects(): void
    {
        $this->register()->assertCreated()->assertJsonPath('token_endpoint_auth_method', 'none');
        $this->register('http://localhost:33418/callback')->assertCreated();
        $this->register('https://evil.test/callback')->assertStatus(400);
        $this->register('https://claude.ai.evil.test/cb')->assertStatus(400);
    }

    public function test_registration_is_rate_limited(): void
    {
        foreach (range(1, 10) as $i) {
            $this->register()->assertCreated();
        }
        $this->register()->assertTooManyRequests();
        // khám phá không bị giới hạn chung
        $this->getJson('/.well-known/oauth-protected-resource')->assertOk();
    }

    public function test_consent_screen_is_kairo_styled_and_needs_login(): void
    {
        $id = $this->register()->json('client_id');
        $query = http_build_query(['client_id' => $id, 'redirect_uri' => 'https://claude.ai/api/mcp/auth_callback', 'response_type' => 'code',
            'scope' => 'mcp:use', 'state' => 'xyz', 'code_challenge' => str_repeat('a', 43), 'code_challenge_method' => 'S256']);

        $this->get('/oauth/authorize?'.$query)->assertRedirect(route('login'));
        $this->actingAs($this->me)->get('/oauth/authorize?'.$query)->assertOk()
            ->assertSee('Claude wants to access your Kairo')->assertSee('It cannot delete anything')
            ->assertSee($this->me->email)->assertSee('claude.ai');
    }

    public function test_tool_calls_are_limited_per_user_and_app(): void
    {
        [$a, $b] = [Client::factory()->create(), Client::factory()->create()];
        $ping = ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'ping'];

        Passport::actingAs($this->me, ['mcp:use'], 'api', $a);
        foreach (range(1, 120) as $i) {
            $this->postJson('/mcp', $ping)->assertOk();
        }
        $this->postJson('/mcp', $ping)->assertTooManyRequests();

        Passport::actingAs($this->me, ['mcp:use'], 'api', $b);
        $this->postJson('/mcp', $ping)->assertOk();
    }
}
