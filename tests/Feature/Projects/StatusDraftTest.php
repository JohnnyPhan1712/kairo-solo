<?php

namespace Tests\Feature\Projects;

use App\Models\AuditLog;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusDraft;
use App\Models\StatusUpdate;
use App\Models\Task;
use App\Services\InboxService;
use App\Services\StatusUpdateService;
use Carbon\CarbonImmutable;
use Tests\Feature\Mcp\McpTestCase;

/** BR03.07: bản nháp, mục nổi bật của bài cập nhật trạng thái, nhắc thứ Sáu. $me là Chủ dự án, $other là thành viên. */
class StatusDraftTest extends McpTestCase
{
    private Project $team;

    protected function setUp(): void
    {
        parent::setUp();
        $this->team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $this->actingAs($this->me);
    }

    private function draft(string $status = 'at_risk'): StatusDraft
    {
        return StatusDraft::findOrFail($this->postJson("/projects/{$this->team->id}/status-drafts", ['status' => $status])->assertCreated()->json('id'));
    }

    public function test_a_draft_stays_private_until_it_is_posted(): void
    {
        $d = $this->draft();
        $this->patchJson("/status-drafts/{$d->id}", ['title' => '', 'body' => '<p>Late<script>x</script></p>', 'fields' => ['dates']])->assertOk();
        $this->assertStringNotContainsString('script', $d->fresh()->body);
        $this->assertNull($this->team->fresh()->status);
        $this->assertSame(0, InboxNotification::where('type', 'status')->count());
        $this->assertSame(0, AuditLog::where('auditable_type', 'status_draft')->count());

        $this->actingAs($this->other)->get("/status-drafts/{$d->id}")->assertForbidden();
        $this->patchJson("/status-drafts/{$d->id}", ['title' => 'x'])->assertForbidden();
        $this->postJson("/status-drafts/{$d->id}/post")->assertForbidden();
        $this->assertSame([], app(StatusUpdateService::class)->overview($this->team, $this->other)['drafts']);

        $this->actingAs($this->me)->get("/status-drafts/{$d->id}")->assertOk()->assertSee('Build your update');
        $this->postJson("/status-drafts/{$d->id}/post", ['status' => 'on_track'])->assertOk()->assertJsonPath('status', 'on_track')->assertJsonPath('fields', ['dates']);
        $this->assertModelMissing($d);
        $this->assertSame('on_track', $this->team->fresh()->status);
        $this->assertSame([$this->other->id], InboxNotification::where('type', 'status')->pluck('user_id')->all());
        $this->postJson("/status-drafts/{$d->id}/post")->assertNotFound();
    }

    public function test_the_author_picks_collaborators_who_can_edit_and_post(): void
    {
        $d = $this->draft();
        $this->patchJson("/status-drafts/{$d->id}", ['collaborators' => [$this->me->id]])->assertUnprocessable(); // người viết không tự thêm mình
        $this->patchJson("/status-drafts/{$d->id}", ['collaborators' => [$this->other->id]])->assertOk()->assertJsonPath('collaborators', [$this->other->id]);

        $this->actingAs($this->other)->get("/status-drafts/{$d->id}")->assertOk();
        $this->assertCount(1, app(StatusUpdateService::class)->overview($this->team, $this->other)['drafts']);
        $this->patchJson("/status-drafts/{$d->id}", ['collaborators' => []])->assertForbidden();
        $this->deleteJson("/status-drafts/{$d->id}")->assertForbidden();

        ProjectMember::where(['project_id' => $this->team->id, 'user_id' => $this->other->id])->firstOrFail()->update(['role' => ProjectMember::VIEWER]);
        $this->get("/status-drafts/{$d->id}")->assertForbidden();
        $this->actingAs($this->me)->patchJson("/status-drafts/{$d->id}", ['collaborators' => [$this->other->id]])->assertUnprocessable();
        ProjectMember::where(['project_id' => $this->team->id, 'user_id' => $this->other->id])->firstOrFail()->update(['role' => ProjectMember::EDITOR]);

        $this->actingAs($this->other)->postJson("/status-drafts/{$d->id}/post")->assertOk()->assertJsonPath('by', $this->other->name);
    }

    public function test_editing_a_post_keeps_the_changes_aside_until_saved(): void
    {
        $post = StatusUpdate::findOrFail($this->postJson("/status-drafts/{$this->draft()->id}/post", ['title' => 'Week 1'])->json('id'));
        $open = fn () => (int) basename($this->postJson("/status-updates/{$post->id}/draft")->assertOk()->json('url'));
        $id = $open();
        $this->patchJson("/status-drafts/$id", ['title' => 'Week one'])->assertOk();
        $this->assertSame('Week 1', $post->fresh()->title);
        $this->assertSame($id, $open());
        $this->assertSame('Week one', StatusDraft::find($id)->title);
        $this->assertSame([], app(StatusUpdateService::class)->overview($this->team, $this->me)['drafts']); // nháp sửa bài không nằm ở Drafts

        $this->travel(5)->minutes();
        $post->update(['title' => 'Elsewhere', 'edited_at' => now()]); // bài đổi ở nơi khác sau nháp: chép lại
        $this->assertSame($id, $open());
        $this->assertSame('Elsewhere', StatusDraft::find($id)->title);

        $post->update(['title' => 'Elsewhere', 'edited_at' => now()->addMinute()]); // bài đổi trong lúc đang sửa: không ghi đè
        $this->postJson("/status-drafts/$id/post", ['title' => 'Mine'])->assertStatus(409);
        $this->assertSame('Elsewhere', $post->fresh()->title);
        $open();
        $this->postJson("/status-drafts/$id/post", ['title' => ''])->assertOk()->assertJsonPath('title', 'Elsewhere')->assertJsonPath('id', $post->id);
        $this->assertSame(1, InboxNotification::where('type', 'status')->count());

        $id = $open();
        $this->deleteJson("/status-updates/{$post->id}")->assertOk(); // bài vào Trash thì không lưu đè được nữa
        $this->postJson("/status-drafts/$id/post")->assertForbidden();
    }

    public function test_highlights_are_counted_by_the_server(): void
    {
        $now = CarbonImmutable::parse('2026-12-02 12:00', 'UTC');
        $this->travelTo($now);
        $make = fn (string $title, array $attrs = []) => $this->task($title, $attrs + ['project_id' => $this->team->id]);
        $make('Done', ['status' => Task::DONE, 'completed_at' => $now->subDays(3)]);
        $make('Long done', ['status' => Task::DONE, 'completed_at' => $now->subDays(20), 'assignee_id' => null]);
        $make('Late', ['due_at' => $now->subDay(), 'assignee_id' => $this->other->id]);
        $make('Soon', ['due_at' => $now->addDay()]);
        $make('Launch', ['is_milestone' => true, 'due_at' => $now->addDays(10)]);
        $d = $this->draft();
        $add = fn (array $of) => $this->postJson("/status-drafts/{$d->id}/highlights", $of)->assertOk()->json('highlights');

        $this->assertSame(['Done'], array_column($add(['kind' => 'tasks', 'state' => 'completed', 'weeks' => 2])[0]['items'], 'title'));
        $this->assertSame(['Late'], array_column($add(['kind' => 'tasks', 'state' => 'overdue', 'weeks' => 1])[1]['items'], 'title'));
        $this->assertSame(['Launch'], array_column($add(['kind' => 'milestones', 'state' => 'upcoming', 'weeks' => 2])[2]['items'], 'title'));
        $rows = $add(['kind' => 'incomplete_assignee'])[3]['rows'];
        $this->assertEqualsCanonicalizing([['label' => $this->me->name, 'n' => 1], ['label' => $this->other->name, 'n' => 1]], $rows);
        $done = array_column($add(['kind' => 'completed_assignee', 'rows' => [['label' => 'Fake', 'n' => 99]]])[4]['rows'], 'n', 'label');
        $this->assertEquals([$this->me->name => 1, 'Unassigned' => 1], $done);
        $list = $add(['kind' => 'incomplete_section']);
        $this->assertSame(['To do', 'Doing', 'Done'], array_column($list[5]['rows'], 'label'));

        $make('Done too', ['status' => Task::DONE, 'completed_at' => $now->subDay()]);
        $key = $list[0]['key'];
        $fresh = $this->putJson("/status-drafts/{$d->id}/highlights/$key")->assertOk()->json('highlights');
        $this->assertSame([$key, ['Done too', 'Done']], [$fresh[0]['key'], array_column($fresh[0]['items'], 'title')]);
        $this->deleteJson("/status-drafts/{$d->id}/highlights/$key")->assertOk()->assertJsonCount(5, 'highlights');
        $this->putJson("/status-drafts/{$d->id}/highlights/$key")->assertNotFound();
        $this->postJson("/status-drafts/{$d->id}/highlights", ['kind' => 'nope'])->assertUnprocessable();
        $this->actingAs($this->other)->postJson("/status-drafts/{$d->id}/highlights", ['kind' => 'tasks'])->assertForbidden();

        $this->actingAs($this->me)->postJson("/status-drafts/{$d->id}/post")->assertOk()->assertJsonCount(5, 'highlights');
    }

    public function test_friday_reminder_is_mine_and_skips_a_week_with_an_update(): void
    {
        $this->me->update(['timezone' => 'UTC']);
        $this->patchJson("/projects/{$this->team->id}/status-reminder", ['on' => true])->assertOk()->assertJsonPath('on', true);
        $count = fn () => InboxNotification::where('type', 'status_reminder')->count();
        $run = fn (string $at) => [$this->travelTo(CarbonImmutable::parse($at, 'UTC')), $this->artisan('notifications:send')->assertSuccessful()];

        $run('2026-12-03 10:00'); // thứ Năm
        $run('2026-12-04 08:59');
        $this->assertSame(0, $count());
        $run('2026-12-04 09:00');
        $run('2026-12-04 09:01');
        $this->assertSame([$this->me->id], InboxNotification::where('type', 'status_reminder')->pluck('user_id')->all());
        $row = collect(app(InboxService::class)->feed($this->me))->firstWhere('type', 'status_reminder');
        $this->assertSame(['Time to post a status update for Team', "/projects/{$this->team->id}?view=overview"], [$row['text'], $row['url']]);

        $this->travelTo(CarbonImmutable::parse('2026-12-09 10:00', 'UTC'));
        $this->postJson("/status-drafts/{$this->draft()->id}/post")->assertOk();
        $run('2026-12-11 10:00'); // tuần đã có bài
        $this->assertSame(1, $count());
        $run('2026-12-18 10:00');
        $this->assertSame(2, $count());
        $this->patchJson("/projects/{$this->team->id}/status-reminder", ['on' => false])->assertOk();
        $run('2026-12-25 10:00');
        $this->assertSame(2, $count());
    }
}
