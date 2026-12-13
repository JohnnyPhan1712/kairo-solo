<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\Token;

/** Bước 9: Settings › Integrations liệt kê ứng dụng đã kết nối, Ngắt kết nối là mất quyền ngay. */
class ConnectedAppsTest extends McpTestCase
{
    private function token(User $user, Client $client, array $attrs = []): Token
    {
        $token = Token::forceCreate($attrs + ['id' => Str::random(80), 'user_id' => $user->id, 'client_id' => $client->id, 'scopes' => ['mcp:use'],
            'revoked' => false, 'created_at' => now(), 'updated_at' => now(), 'expires_at' => now()->addHour()]);
        DB::table('oauth_refresh_tokens')->insert(['id' => Str::random(80), 'access_token_id' => $token->id, 'revoked' => false, 'expires_at' => now()->addDays(90)]);

        return $token;
    }

    public function test_lists_only_my_connected_apps(): void
    {
        $claude = Client::factory()->create(['name' => 'Claude Code']);
        $old = Client::factory()->create(['name' => 'Gone app']);
        $theirs = Client::factory()->create(['name' => 'Their app']);
        $this->token($this->me, $claude, ['created_at' => now()->subDays(3)]);
        $this->token($this->me, $claude);
        $this->token($this->me, $old, ['revoked' => true]);
        $this->token($this->other, $theirs);

        $this->actingAs($this->me)->get('/settings/apps?partial=1')->assertOk()
            ->assertSee('Claude Code')->assertDontSee('Gone app')->assertDontSee('Their app')->assertSee('Disconnect')
            // Thẻ hướng dẫn kết nối nhanh MCP luôn hiện kể cả khi đã có ứng dụng ủy quyền
            ->assertSee('Connect an AI assistant (MCP)')
            ->assertSee(url('/mcp'))
            ->assertSee('claude mcp add --transport http kairo '.url('/mcp'))
            ->assertSee('Claude.ai')
            ->assertSee('mcp-remote');
        // Mở thẳng link: về My tasks kèm hộp Settings ở mục Apps
        $this->actingAs($this->me)->get('/settings/apps')->assertRedirect('/my-tasks?settings=integrations');
    }

    public function test_expired_key_counts_only_while_its_refresh_token_works(): void
    {
        $renewable = Client::factory()->create(['name' => 'Renewable']);
        $dead = Client::factory()->create(['name' => 'Dead refresh']);
        $this->token($this->me, $renewable, ['created_at' => now()->subDays(5), 'expires_at' => now()->subDays(5)->addHour()]);
        $old = $this->token($this->me, $dead, ['expires_at' => now()->subMinute()]);
        DB::table('oauth_refresh_tokens')->where('access_token_id', $old->id)->update(['revoked' => true]);

        $this->travelTo(now()); // diffForHumans tính từ lúc này
        $this->actingAs($this->me)->get('/settings/apps?partial=1')->assertOk()
            ->assertSee('Renewable')->assertDontSee('Dead refresh')
            ->assertSee('Connected '.now()->subDays(5)->tz($this->me->timezone)->format('M j, Y'))->assertSee('Last used 5 days ago');
    }

    public function test_disconnect_revokes_access_at_once(): void
    {
        $client = Client::factory()->create(['name' => 'Claude']);
        $token = $this->token($this->me, $client);
        DB::table('oauth_auth_codes')->insert(['id' => Str::random(80), 'user_id' => $this->me->id, 'client_id' => $client->id, 'revoked' => false, 'expires_at' => now()->addMinutes(10)]);

        $this->actingAs($this->me)->delete("/settings/apps/{$client->id}")->assertRedirect();
        $this->assertTrue($token->fresh()->revoked);
        $this->assertSame(0, DB::table('oauth_auth_codes')->where('revoked', false)->count()); // mã chưa đổi cũng mất hiệu lực
        $this->assertSame(0, DB::table('oauth_refresh_tokens')->where('access_token_id', $token->id)->where('revoked', false)->count());
        $this->actingAs($this->me)->get('/settings/apps?partial=1')
            ->assertSee('No apps connected')
            ->assertSee('Connect an AI assistant (MCP)')
            ->assertSee(url('/mcp'))
            ->assertSee('claude mcp add --transport http kairo '.url('/mcp'));
    }

    public function test_cannot_disconnect_someone_elses_app(): void
    {
        $client = Client::factory()->create();
        $token = $this->token($this->other, $client);

        $this->actingAs($this->me)->delete("/settings/apps/{$client->id}")->assertNotFound();
        $this->assertFalse($token->fresh()->revoked);
    }
}
