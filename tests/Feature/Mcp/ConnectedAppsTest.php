<?php

namespace Tests\Feature\Mcp;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Passport\Client;
use Laravel\Passport\Token;

/** Bước 9: Settings › Apps liệt kê ứng dụng đã kết nối, Ngắt kết nối là mất quyền ngay. */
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
            ->assertSee('Claude Code')->assertDontSee('Gone app')->assertDontSee('Their app')->assertSee('Disconnect');
        // Mở thẳng link: về My tasks kèm hộp Settings ở mục Apps
        $this->actingAs($this->me)->get('/settings/apps')->assertRedirect('/my-tasks?settings=apps');
    }

    public function test_disconnect_revokes_access_at_once(): void
    {
        $client = Client::factory()->create(['name' => 'Claude']);
        $token = $this->token($this->me, $client);

        $this->actingAs($this->me)->delete("/settings/apps/{$client->id}")->assertRedirect();
        $this->assertTrue($token->fresh()->revoked);
        $this->assertSame(0, DB::table('oauth_refresh_tokens')->where('access_token_id', $token->id)->where('revoked', false)->count());
        $this->actingAs($this->me)->get('/settings/apps?partial=1')->assertSee('No apps connected');
    }

    public function test_cannot_disconnect_someone_elses_app(): void
    {
        $client = Client::factory()->create();
        $token = $this->token($this->other, $client);

        $this->actingAs($this->me)->delete("/settings/apps/{$client->id}")->assertNotFound();
        $this->assertFalse($token->fresh()->revoked);
    }
}
