<?php

namespace Tests\Feature\Mcp;

use App\Mcp\Servers\KairoServer;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;
use Laravel\Mcp\Server\Testing\TestResponse;
use Tests\TestCase;

/** Nền chung cho test MCP: gọi tool như agent đã đăng nhập OAuth (guard api). */
abstract class McpTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $me;

    protected User $other;

    protected function setUp(): void
    {
        parent::setUp();
        // Khóa Passport không vào git: máy mới (clone, CI) tự tạo trước mọi test MCP; máy đã có đủ hai khóa thì giữ nguyên
        if (! file_exists(storage_path('oauth-private.key')) || ! file_exists(storage_path('oauth-public.key'))) {
            Artisan::call('passport:keys', ['--force' => true]);
        }
        [$this->me, $this->other] = User::factory()->count(2)->create()->all();
    }

    protected function mcp(string $tool, array $args = [], ?User $as = null): TestResponse
    {
        // get_task → App\Mcp\Tools\GetTaskTool
        return KairoServer::actingAs($as ?? $this->me, 'api')->tool('App\\Mcp\\Tools\\'.Str::studly($tool).'Tool', $args);
    }

    /** structuredContent của kết quả (TestResponse của laravel/mcp không có json()). */
    protected function data(TestResponse $response, ?string $key = null): mixed
    {
        $response->assertOk();

        return data_get((fn () => $this->structuredContent())->call($response), $key);
    }

    protected function project(User $owner, string $name = 'Proj', ?User $member = null, string $role = ProjectMember::EDITOR): Project
    {
        $project = app(ProjectService::class)->create($owner, $name);
        if ($member) {
            $project->members()->create(['user_id' => $member->id, 'role' => $role]);
        }

        return $project;
    }

    protected function task(string $title, array $attrs = []): Task
    {
        return Task::create($attrs + ['title' => $title, 'status' => Task::TODO, 'creator_id' => $this->me->id, 'assignee_id' => $this->me->id]);
    }
}
