<?php

namespace Tests\Feature\Projects;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Services\InboxService;
use Tests\Feature\Mcp\McpTestCase;

/** BR110 (2026-11-30): bài cập nhật trạng thái, mô tả dự án, dữ liệu Overview. $me là Chủ dự án, $other là thành viên. */
class StatusUpdateTest extends McpTestCase
{
    private Project $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $this->actingAs($this->me);
    }

    private function send(string $status = 'at_risk', array $more = []): StatusUpdate
    {
        return StatusUpdate::findOrFail($this->postJson("/projects/{$this->team->id}/status-updates", ['status' => $status] + $more)->assertCreated()->json('id'));
    }

    private function member(): ProjectMember
    {
        return ProjectMember::where(['project_id' => $this->team->id, 'user_id' => $this->other->id])->firstOrFail();
    }

    public function test_posting_sets_the_label_cleans_the_body_and_tells_the_other_members(): void
    {
        $u = $this->send('at_risk', ['title' => ' ', 'body' => '<p>Late<script>x</script></p>']);
        $this->assertStringStartsWith('Team - ', $u->title);
        $this->assertStringNotContainsString('script', $u->body);
        $this->assertSame('at_risk', $this->team->fresh()->status);
        $this->assertSame([$this->other->id], InboxNotification::where('type', 'status')->pluck('user_id')->all());

        $inbox = fn () => collect(app(InboxService::class)->feed($this->other))->where('type', 'status');
        $row = $inbox()->first();
        $this->assertStringContainsString('set the status of Team to At risk', $row['text']);
        $this->assertSame("/projects/{$this->team->id}?status={$u->id}", $row['url']);
        $this->actingAs($this->other)->getJson('/inbox/peek')->assertJsonPath('count', 1);

        $this->actingAs($this->me)->deleteJson("/projects/{$this->team->id}/members/{$this->other->id}")->assertOk(); // rời dự án thì không còn thấy
        $this->assertCount(0, $inbox());
        $this->actingAs($this->other)->getJson('/inbox/peek')->assertJsonPath('count', 0);
    }

    public function test_label_follows_the_latest_update_left(): void
    {
        $first = $this->send('on_track');
        $last = $this->send('off_track');
        $this->patchJson("/status-updates/{$last->id}", ['status' => 'on_hold'])->assertOk()->assertJsonPath('edited', true);
        $this->assertSame('on_hold', $this->team->fresh()->status);
        $this->assertSame(2, InboxNotification::where('type', 'status')->count()); // sửa không báo lại

        $batch = $this->deleteJson("/status-updates/{$last->id}")->assertOk()->json('batch_id');
        $this->assertSame('on_track', $this->team->fresh()->status);
        $this->assertCount(1, app(InboxService::class)->feed($this->other));
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame('on_hold', $this->team->fresh()->status);

        $this->deleteJson("/status-updates/{$last->id}")->assertOk();
        $this->deleteJson("/status-updates/{$first->id}")->assertOk();
        $this->assertNull($this->team->fresh()->status);
        $this->get('/trash')->assertOk()->assertSee($first->title);
    }

    public function test_only_editors_post_and_only_the_author_or_owner_changes_a_post(): void
    {
        $mine = $this->send();
        $theirs = $this->actingAs($this->other)->postJson("/projects/{$this->team->id}/status-updates", ['status' => 'complete'])->assertCreated()->json('id');
        $this->patchJson("/status-updates/{$mine->id}", ['title' => 'x'])->assertForbidden();
        $this->deleteJson("/status-updates/{$mine->id}")->assertForbidden();
        $this->patchJson("/status-updates/$theirs", ['title' => 'Done'])->assertOk();
        $this->actingAs($this->me)->patchJson("/status-updates/$theirs", ['title' => 'Owner'])->assertOk();

        foreach ([ProjectMember::COMMENTER, ProjectMember::VIEWER] as $role) {
            $this->member()->update(['role' => $role]);
            $this->actingAs($this->other)->postJson("/projects/{$this->team->id}/status-updates", ['status' => 'complete'])->assertForbidden();
            $this->patchJson("/status-updates/$theirs", ['title' => 'x'])->assertForbidden();
            $this->patchJson("/projects/{$this->team->id}/description", ['description' => 'x'])->assertForbidden();
            $this->get("/projects/{$this->team->id}")->assertOk();
        }
        $this->team->update(['archived_at' => now()]);
        $this->actingAs($this->me)->postJson("/projects/{$this->team->id}/status-updates", ['status' => 'complete'])->assertForbidden();
        $this->deleteJson("/status-updates/{$mine->id}")->assertForbidden();
    }

    public function test_rejects_bad_input_and_outsiders(): void
    {
        $url = "/projects/{$this->team->id}/status-updates";
        $this->postJson($url, ['status' => null])->assertUnprocessable();
        $this->postJson($url, ['status' => 'nope'])->assertUnprocessable();
        $this->postJson($url, ['status' => 'at_risk', 'title' => str_repeat('a', 256)])->assertUnprocessable();
        $this->deleteJson("/projects/{$this->team->id}/members/{$this->other->id}")->assertOk();
        $this->actingAs($this->other)->postJson($url, ['status' => 'at_risk'])->assertForbidden();
    }

    public function test_description_and_overview_data(): void
    {
        $this->patchJson("/projects/{$this->team->id}/description", ['description' => '<p>Hi<img src=x onerror=1></p>'])->assertOk();
        $this->assertStringNotContainsString('onerror', $this->team->fresh()->description);
        $this->send('on_track', ['title' => 'Week 1']);
        $this->get("/projects/{$this->team->id}")->assertOk()->assertSee('Week 1');
        $this->patchJson("/projects/{$this->team->id}/description", ['description' => null])->assertOk()->assertJsonPath('description', '');
    }

    public function test_project_delete_and_restore_keep_updates_and_label(): void
    {
        $u = $this->send('off_track');
        $batch = $this->deleteJson("/projects/{$this->team->id}")->assertOk()->json('batch_id');
        $this->assertSoftDeleted($u);
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($u);
        $this->assertSame('off_track', $this->team->fresh()->status);
    }
}
