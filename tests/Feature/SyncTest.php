<?php

namespace Tests\Feature;

use App\Models\InboxNotification;
use App\Models\Meeting;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\SyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kiểm thử hệ thống đồng bộ trực tiếp (sync_stamps, GET /sync/pulse, chống IDOR và JSON reload các màn). */
class SyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_pulse_requires_authentication(): void
    {
        $this->getJson('/sync/pulse?scopes=user:1')->assertUnauthorized();
    }

    public function test_pulse_rejects_idor_scopes_for_other_users_projects_and_meetings(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $bobsProject = app(ProjectService::class)->create($bob, 'Secret');
        $bobsMeeting = Meeting::create([
            'user_id' => $bob->id,
            'project_id' => $bobsProject->id,
            'source' => 'recording',
            'title' => 'Private Sync',
            'status' => 'ready',
        ]);

        $res = $this->actingAs($alice)->getJson(
            "/sync/pulse?scopes=user:{$alice->id},user:{$bob->id},inbox:{$bob->id},project:{$bobsProject->id},meeting:{$bobsMeeting->id},bad:scope"
        )->assertOk();

        $stamps = $res->json('stamps');
        $this->assertArrayHasKey("user:{$alice->id}", $stamps);
        $this->assertArrayNotHasKey("user:{$bob->id}", $stamps);
        $this->assertArrayNotHasKey("inbox:{$bob->id}", $stamps);
        $this->assertArrayNotHasKey("project:{$bobsProject->id}", $stamps);
        $this->assertArrayNotHasKey("meeting:{$bobsMeeting->id}", $stamps);

        $denied = $res->json('denied');
        $this->assertContains("user:{$bob->id}", $denied);
        $this->assertContains("inbox:{$bob->id}", $denied);
        $this->assertContains("project:{$bobsProject->id}", $denied);
        $this->assertContains("meeting:{$bobsMeeting->id}", $denied);
    }

    public function test_task_comment_inbox_and_dependency_mutations_bump_expected_stamps(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Alpha');
        $project->members()->create(['user_id' => $member->id, 'role' => ProjectMember::EDITOR]);

        $scopes = "user:{$member->id},schedule:{$member->id},inbox:{$member->id},project:{$project->id}";
        $v0 = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');

        // Chủ dự án tạo việc và giao cho thành viên
        $taskId = $this->actingAs($owner)->postJson('/tasks', [
            'title' => 'Live Task',
            'project_id' => $project->id,
        ])->assertCreated()->json('id');

        $v1 = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');
        $this->assertGreaterThan($v0["project:{$project->id}"], $v1["project:{$project->id}"]);

        // Giao việc cho thành viên -> bump user + schedule + inbox của thành viên
        $this->actingAs($owner)->patchJson("/tasks/{$taskId}", [
            'assignee_id' => $member->id,
        ])->assertOk();

        $res2 = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}")->assertOk();
        $v2 = $res2->json('stamps');
        $this->assertGreaterThan($v1["user:{$member->id}"], $v2["user:{$member->id}"]);
        $this->assertGreaterThan($v1["schedule:{$member->id}"], $v2["schedule:{$member->id}"]);
        $this->assertGreaterThan($v1["inbox:{$member->id}"], $v2["inbox:{$member->id}"]);
        $this->assertSame(1, $res2->json('unread'));

        // Đánh dấu đã đọc tất cả Inbox -> bump inbox và unread về 0
        $this->actingAs($member)->postJson('/inbox/notifications/read')->assertOk();
        $res3 = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}")->assertOk();
        $inboxVer = $res3->json("stamps.inbox:{$member->id}");
        $this->assertGreaterThan($v2["inbox:{$member->id}"], $inboxVer);
        $this->assertSame(0, $res3->json('unread'));

        // Truyền đúng iv hiện tại -> server bỏ qua đếm Inbox (không trả trường unread)
        $res3Same = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}&iv={$inboxVer}")->assertOk();
        $this->assertArrayNotHasKey('unread', $res3Same->json());

        // Bình luận trên việc -> bump project + assignee
        $this->actingAs($owner)->postJson("/tasks/{$taskId}/comments", [
            'body' => 'Ping update',
            'mentions' => [],
        ])->assertCreated();
        $v4 = $this->actingAs($member)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');
        $this->assertGreaterThan($res3->json("stamps.project:{$project->id}"), $v4["project:{$project->id}"]);
    }

    public function test_schedule_planner_inbox_and_projects_endpoints_return_json_for_live_reload(): void
    {
        $user = User::factory()->create();
        $project = app(ProjectService::class)->create($user, 'Board');
        $task = Task::create([
            'creator_id' => $user->id,
            'assignee_id' => $user->id,
            'project_id' => $project->id,
            'title' => 'Sync Item',
            'status' => Task::TODO,
        ]);
        InboxNotification::create(['user_id' => $user->id, 'type' => 'assigned', 'task_id' => $task->id, 'actor_id' => $user->id]);

        $this->actingAs($user)->getJson('/schedule?view=day')
            ->assertOk()
            ->assertJsonStructure(['cfg' => ['hours', 'lunch', 'events'], 'waiting', 'calendars', 'state' => ['tasks', 'blocks']]);

        $this->actingAs($user)->getJson('/planner')
            ->assertOk()
            ->assertJsonStructure(['cfg' => ['hours', 'lunch', 'events'], 'state' => ['tasks', 'blocks']]);

        $this->actingAs($user)->getJson('/inbox')
            ->assertOk()
            ->assertJsonStructure(['rows' => [['id', 'type', 'title', 'read']]]);

        $this->actingAs($user)->getJson('/projects')
            ->assertOk()
            ->assertJsonStructure(['projects' => [['id', 'name', 'role', 'starred']]]);
    }

    public function test_schedule_and_profile_json_saves_return_updated_payloads_and_bump_stamps(): void
    {
        $user = User::factory()->create(['name' => 'Old Name']);
        $scopes = "user:{$user->id},schedule:{$user->id}";
        $v0 = $this->actingAs($user)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');

        $this->actingAs($user)->patchJson('/profile', [
            'name' => 'New Name',
            'about' => 'Hello bio',
        ])->assertOk()->assertJson(['saved' => true, 'name' => 'New Name', 'about' => 'Hello bio']);

        $v1 = $this->actingAs($user)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');
        $this->assertGreaterThan($v0["user:{$user->id}"], $v1["user:{$user->id}"]);

        $this->actingAs($user)->patchJson('/settings/schedule', [
            'hours' => [1 => ['start' => '09:00', 'end' => '18:00']],
            'lunch' => ['start' => '12:00', 'end' => '13:00'],
        ])->assertOk()->assertJsonPath('saved', true)->assertJsonPath('lunch', ['12:00', '13:00']);

        $v2 = $this->actingAs($user)->getJson("/sync/pulse?scopes={$scopes}")->assertOk()->json('stamps');
        $this->assertGreaterThan($v1["schedule:{$user->id}"], $v2["schedule:{$user->id}"]);
    }

    public function test_sync_service_batches_duplicate_touches_and_sorts_scopes(): void
    {
        $sync = app(SyncService::class);
        $sync->touch(['project:9', 'user:2', 'project:9', 'user:2']);
        $first = $sync->stamps(['project:9', 'user:2']);
        $this->assertSame(['project:9' => 1, 'user:2' => 1], $first);

        $sync->touch(['user:2', 'project:9']);
        $second = $sync->stamps(['project:9', 'user:2']);
        $this->assertSame(['project:9' => 2, 'user:2' => 2], $second);
    }

    public function test_write_response_attaches_x_sync_stamps_header_without_leaking_other_users_scopes(): void
    {
        $owner = User::factory()->create();
        $member = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Alpha');
        $project->members()->create(['user_id' => $member->id, 'role' => ProjectMember::EDITOR]);

        $created = $this->actingAs($owner)->postJson('/tasks', [
            'title' => 'Header Task',
            'project_id' => $project->id,
        ])->assertCreated();

        $stamps = json_decode((string) $created->headers->get('X-Sync-Stamps'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey("project:{$project->id}", $stamps);
        $this->assertGreaterThan(0, $stamps["project:{$project->id}"]);

        // Giao việc cho thành viên khác: header không được lộ scope user/inbox/schedule của thành viên đó
        $assigned = $this->actingAs($owner)->patchJson('/tasks/'.$created->json('id'), [
            'assignee_id' => $member->id,
        ])->assertOk();

        $assignedStamps = json_decode((string) $assigned->headers->get('X-Sync-Stamps'), true, 512, JSON_THROW_ON_ERROR);
        $this->assertArrayHasKey("project:{$project->id}", $assignedStamps);
        $this->assertArrayNotHasKey("user:{$member->id}", $assignedStamps);
        $this->assertArrayNotHasKey("inbox:{$member->id}", $assignedStamps);
        $this->assertArrayNotHasKey("schedule:{$member->id}", $assignedStamps);
    }
}
