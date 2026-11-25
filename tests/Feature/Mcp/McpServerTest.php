<?php

namespace Tests\Feature\Mcp;

use App\Models\ProjectMember;
use Laravel\Passport\Passport;

/** Khung MCP: /mcp chỉ nhận OAuth (auth:api), tài khoản khóa bị chặn, get_task đi qua Policy. */
class McpServerTest extends McpTestCase
{
    private function rpc(string $method, array $params = []): array
    {
        return ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params];
    }

    public function test_mcp_endpoint_needs_an_oauth_token(): void
    {
        $this->postJson('/mcp', $this->rpc('tools/list'))->assertUnauthorized();
        // Đăng nhập web (session) không đủ: /mcp không nằm trong nhóm web
        $this->actingAs($this->me)->postJson('/mcp', $this->rpc('tools/list'))->assertUnauthorized();
    }

    public function test_oauth_user_lists_tools_and_locked_account_is_refused(): void
    {
        Passport::actingAs($this->me, ['mcp:use']);
        $names = collect($this->postJson('/mcp', $this->rpc('tools/list'))->assertOk()->json('result.tools'))->pluck('name');
        $this->assertContains('get_task', $names);

        Passport::actingAs($this->me, []); // chìa không cấp cho MCP
        $this->postJson('/mcp', $this->rpc('tools/list'))->assertForbidden();

        $this->me->forceFill(['is_locked' => true])->save();
        Passport::actingAs($this->me->fresh(), ['mcp:use']);
        $this->postJson('/mcp', $this->rpc('tools/list'))->assertForbidden();
    }

    public function test_get_task_returns_own_and_project_tasks(): void
    {
        $mine = $this->task('My own task');
        $this->mcp('get_task', ['task_id' => $mine->id])->assertOk()->assertStructuredContentPath('task.title', 'My own task');

        // Viewer xem được việc dự án
        $project = $this->project($this->other, 'Shared', $this->me, ProjectMember::VIEWER);
        $shared = $this->task('Shared task', ['project_id' => $project->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->mcp('get_task', ['task_id' => $shared->id])->assertOk()->assertStructuredContentPath('task.project.name', 'Shared');
    }

    public function test_hidden_and_missing_tasks_give_the_same_error(): void
    {
        $private = $this->task('Their private task', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $outsider = $this->task('Outsider', ['project_id' => $this->project($this->other)->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        foreach ([$private->id, $outsider->id, 999999] as $id) {
            $this->mcp('get_task', ['task_id' => $id])->assertHasErrors(['Task not found.'])->assertDontSee('Their private task');
        }
        $this->mcp('get_task', [])->assertHasErrors();
    }
}
