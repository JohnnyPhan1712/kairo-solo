<?php

namespace Tests\Feature\Projects;

use App\Mail\NotificationMail;
use App\Mail\ProjectInvitationMail;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InboxService;
use App\Services\MembershipService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Thành viên và lời mời: UC03.03, UC03.04 (BR03.01, BR03.02). */
class MembershipTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function url(string $path = ''): string
    {
        return "/projects/{$this->project->id}$path";
    }

    /** UC03.06: Chủ dự án chuyển cho Biên tập, thành Biên tập và rời được; hai lần chuyển thì lần sau bị chặn. */
    public function test_owner_hands_the_project_to_an_editor(): void
    {
        $viewer = User::factory()->create();
        $locked = User::factory()->create(['is_locked' => true]);
        $this->project->members()->createMany([['user_id' => $viewer->id, 'role' => 'viewer'], ['user_id' => $locked->id, 'role' => 'editor']]);
        $put = fn (User $by, int $to) => $this->actingAs($by)->putJson($this->url('/owner'), ['user_id' => $to]);

        $put($this->editor, $this->editor->id)->assertForbidden();
        foreach ([$viewer->id, $locked->id, $this->owner->id, User::factory()->create()->id, 'x'] as $id) {
            $this->actingAs($this->owner)->putJson($this->url('/owner'), ['user_id' => $id])->assertJsonValidationErrors('user_id');
        }
        $this->project->update(['archived_at' => now()]); // dự án lưu trữ vẫn chuyển được
        $this->getJson($this->url('/members'))->assertJson(['owner' => false, 'transfer' => true]);
        $put($this->owner, $this->editor->id)->assertNoContent();

        $this->assertSame(['editor', 'owner'], [$this->project->roleOf($this->owner), $this->project->roleOf($this->editor)]);
        $this->assertSame(1, $this->project->members()->where('role', 'owner')->count());
        $put($this->owner, $this->editor->id)->assertForbidden();
        $this->assertStringContainsString('made you the owner', app(InboxService::class)->feed($this->editor)[0]['text']);

        $batch = DB::table('audit_logs')->where('auditable_type', 'project_member')->latest('id')->value('batch_id');
        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertForbidden(); // không Undo lấy lại được quyền
        $this->assertSame('owner', $this->project->roleOf($this->editor));
        $this->deleteJson($this->url('/membership'))->assertOk();
        $this->assertNull($this->project->roleOf($this->owner));
    }

    /** Undo lô cũ (thêm, đổi vai trò) không gỡ, không hạ được người nay đã là Chủ dự án. */
    public function test_undoing_an_older_role_change_cannot_touch_the_new_owner(): void
    {
        $this->actingAs($this->owner)->patchJson($this->url("/members/{$this->editor->id}"), ['role' => 'viewer'])->assertNoContent();
        $this->patchJson($this->url("/members/{$this->editor->id}"), ['role' => 'editor'])->assertNoContent();
        $batch = DB::table('audit_logs')->where('auditable_type', 'project_member')->latest('id')->value('batch_id');
        $this->putJson($this->url('/owner'), ['user_id' => $this->editor->id])->assertNoContent();
        $this->postJson("/undo/$batch")->assertForbidden();
        $this->assertSame('owner', $this->project->roleOf($this->editor));
    }

    /** Yêu cầu đã qua kiểm quyền trước khi người kia thành chủ: không hạ, không gỡ được chủ mới. */
    public function test_a_stale_request_cannot_demote_or_remove_the_new_owner(): void
    {
        $stale = $this->project->members()->where('user_id', $this->editor->id)->first();
        $service = app(MembershipService::class);
        $service->transfer($this->project, $this->editor->id, $this->owner);
        foreach ([fn () => $service->changeRole($stale, 'viewer'), fn () => $service->remove($stale)] as $try) {
            try {
                $try();
                $this->fail('expected a refusal');
            } catch (ValidationException) {
            }
        }
        $this->assertSame('owner', $this->project->roleOf($this->editor));
    }

    /** Rà soát S2: mời qua email tối đa 10 request mỗi phút mỗi người, và mỗi dự án tối đa 100 lời mời đang chờ. */
    public function test_email_invitations_are_rate_limited_and_capped_per_project(): void
    {
        Mail::fake();
        $this->project->invitations()->createMany(array_map(fn ($i) => [
            'email' => "p$i@example.edu", 'role' => 'viewer', 'token' => User::newToken(), 'invited_by' => $this->owner->id, 'expires_at' => now()->addDay(),
        ], range(1, 99)));
        $post = fn (array $emails) => $this->actingAs($this->owner)->postJson($this->url('/invitations'), ['emails' => $emails, 'role' => 'viewer']);

        $post(['a@example.edu', 'b@example.edu'])->assertJsonValidationErrors('emails'); // 99 đang chờ + 2 > 100: không gửi thư nào
        Mail::assertNothingOutgoing();
        $post(['a@example.edu'])->assertOk()->assertJsonCount(1, 'invited');
        $post(['b@example.edu'])->assertJsonValidationErrors('emails');

        for ($i = 4; $i <= 10; $i++) {
            $post(['bad-address'])->assertStatus(422);
        }
        $post(['bad-address'])->assertStatus(429); // request thứ 11 trong một phút
    }

    /** Rà soát P4: thư mời đi qua hàng đợi `database`, chỉ vào hàng đợi khi transaction commit; worker gửi đúng thư. */
    public function test_invitation_emails_are_queued_after_commit_and_sent_by_the_worker(): void
    {
        config(['queue.default' => 'database']);
        $sent = fn () => app('mailer')->getSymfonyTransport()->messages();
        $this->actingAs($this->owner)->postJson($this->url('/invitations'), [
            'emails' => array_map(fn ($i) => "p$i@example.edu", range(1, 50)), 'role' => 'viewer',
        ])->assertOk()->assertJsonCount(50, 'invited');
        $this->assertSame(50, DB::table('jobs')->count());
        $this->assertCount(0, $sent()); // request không gọi SMTP

        try {
            DB::transaction(function () {
                app(MembershipService::class)->invite($this->project, $this->owner, ['late@example.edu'], 'viewer');
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertSame(50, DB::table('jobs')->count()); // transaction lỗi: không thêm job

        $this->artisan('queue:work', ['--once' => true])->assertExitCode(0);
        $this->assertCount(1, $sent());
        $this->assertSame('p1@example.edu', $sent()[0]->getEnvelope()->getRecipients()[0]->getAddress());
        $this->assertStringContainsString('invited you to Team', $sent()[0]->getOriginalMessage()->getSubject());
    }

    public function test_owner_invites_by_email_each_address_checked_on_its_own(): void
    {
        Mail::fake();
        $this->actingAs($this->owner)->postJson($this->url('/invitations'), [
            'emails' => ['new@example.edu', 'bad-address', strtoupper($this->editor->email)], 'role' => 'viewer',
        ])->assertOk()->assertJsonCount(1, 'invited')->assertJson(['invalid' => ['bad-address'], 'skipped' => [strtolower($this->editor->email)]]);
        Mail::assertQueued(ProjectInvitationMail::class, fn ($m) => $m->hasTo('new@example.edu')); // P4: qua hàng đợi

        $this->postJson($this->url('/invitations'), ['emails' => ['new@example.edu'], 'role' => 'editor'])->assertJson(['skipped' => ['new@example.edu']]); // đang chờ
        $this->getJson($this->url('/members'))->assertJsonPath('pending.0.email', 'new@example.edu')->assertJsonPath('owner', true);

        $this->actingAs($this->editor)->postJson($this->url('/invitations'), ['emails' => ['x@example.edu'], 'role' => 'editor'])->assertForbidden();
        $this->getJson($this->url('/members'))->assertJsonPath('owner', false)->assertJsonMissingPath('pending.0');
    }

    public function test_email_invitation_works_once_and_only_for_that_address(): void
    {
        Mail::fake();
        $this->actingAs($this->owner)->postJson($this->url('/invitations'), ['emails' => ['lan@example.edu'], 'role' => 'editor']);
        $token = ProjectInvitation::where('email', 'lan@example.edu')->value('token');
        auth()->logout();

        $this->get("/invitations/$token")->assertOk()->assertSee('Sign in to join'); // khách
        $this->actingAs(User::factory()->create(['email' => 'other@example.edu']))->get("/invitations/$token")->assertSee('This invitation is for another email');
        $this->post("/invitations/$token")->assertForbidden();

        $lan = User::factory()->create(['email' => 'lan@example.edu']);
        $this->actingAs($lan)->post("/invitations/$token")->assertRedirect(route('projects.show', $this->project));
        $this->assertSame(ProjectMember::EDITOR, $this->project->roleOf($lan));
        $this->actingAs(User::factory()->create(['email' => 'lan2@example.edu']))->get("/invitations/$token")->assertSee('already used');

        $this->travel(8)->days();
        $this->actingAs($this->owner)->postJson($this->url('/invitations'), ['emails' => ['late@example.edu'], 'role' => 'editor']);
        $late = ProjectInvitation::where('email', 'late@example.edu')->value('token');
        $this->travel(8)->days();
        $this->actingAs(User::factory()->create(['email' => 'late@example.edu']))->get("/invitations/$late")->assertSee('has expired');
    }

    public function test_invite_link_per_role_can_be_reset_and_turned_off(): void
    {
        $this->actingAs($this->owner);
        $first = $this->postJson($this->url('/invite-link'), ['role' => 'viewer', 'action' => 'on'])->json('url');
        $this->assertSame($first, $this->postJson($this->url('/invite-link'), ['role' => 'viewer', 'action' => 'on'])->json('url'));
        $second = $this->postJson($this->url('/invite-link'), ['role' => 'viewer', 'action' => 'reset'])->json('url');
        $this->assertNotSame($first, $second);

        $joiner = User::factory()->create();
        $this->actingAs($joiner)->get($first)->assertSee('does not work');
        $this->post($second)->assertRedirect(); // link dùng nhiều lần
        $this->assertSame(ProjectMember::VIEWER, $this->project->roleOf($joiner));
        $this->get($second)->assertRedirect(route('projects.show', $this->project)); // đã là thành viên

        $this->actingAs($this->owner)->postJson($this->url('/invite-link'), ['role' => 'viewer', 'action' => 'off'])->assertJson(['url' => null]);
        $this->actingAs(User::factory()->create())->get($second)->assertSee('does not work');
    }

    public function test_removing_a_member_unassigns_their_tasks_and_keeps_one_owner(): void
    {
        $task = Task::create(['project_id' => $this->project->id, 'creator_id' => $this->owner->id, 'assignee_id' => $this->editor->id, 'title' => 'P', 'status' => Task::TODO]);
        $this->editor->timeBlocks()->createMany([
            ['task_id' => $task->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()],
            ['task_id' => $task->id, 'start_at' => now()->subDay(), 'end_at' => now()->subDay()->addHour()],
        ]);

        $this->actingAs($this->owner)->patchJson($this->url("/members/{$this->owner->id}"), ['role' => 'viewer'])->assertJsonValidationErrors('role');
        $this->deleteJson($this->url("/members/{$this->owner->id}"))->assertJsonValidationErrors('member');
        $this->patchJson($this->url("/members/{$this->editor->id}"), ['role' => 'viewer'])->assertNoContent();

        $this->deleteJson($this->url("/members/{$this->editor->id}"))->assertOk();
        $this->assertNull($this->project->roleOf($this->editor));
        $this->assertSame([null, Task::TODO], [$task->fresh()->assignee_id, $task->fresh()->status]);
        $this->assertCount(1, $task->timeBlocks()->get()); // khối đã qua giữ lại
        $this->actingAs($this->editor)->get($this->url())->assertForbidden(); // mất quyền ngay
    }

    /** Rà soát L4: hạ xuống Viewer thì việc đang giao về chưa giao, như khi gỡ thành viên (chốt Đợt 10). */
    public function test_demoting_to_viewer_unassigns_their_tasks(): void
    {
        $task = Task::create(['project_id' => $this->project->id, 'creator_id' => $this->owner->id, 'assignee_id' => $this->editor->id, 'title' => 'P', 'status' => Task::TODO]);
        $this->editor->timeBlocks()->create(['task_id' => $task->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()]);

        $this->actingAs($this->owner)->patchJson($this->url("/members/{$this->editor->id}"), ['role' => 'viewer'])->assertNoContent();
        $this->assertSame([null, Task::TODO], [$task->fresh()->assignee_id, $task->fresh()->status]);
        $this->assertCount(0, $task->timeBlocks()->get());
    }

    /** Rà soát L4: gỡ thành viên thì bỏ họ khỏi Field access của field và của cột có sẵn. */
    public function test_removing_a_member_drops_them_from_field_access(): void
    {
        $field = $this->project->fields()->create(['name' => 'Grade', 'type' => 'text', 'position' => 9, 'edit_access' => 'selected', 'editor_ids' => [$this->editor->id]]);
        $this->project->update(['column_access' => ['due' => ['access' => 'selected', 'editors' => [$this->editor->id]]]]);

        $this->actingAs($this->owner)->deleteJson($this->url("/members/{$this->editor->id}"))->assertOk();
        $this->assertSame([], $field->fresh()->editor_ids);
        $this->assertSame([], $this->project->fresh()->column_access['due']['editors']);
    }

    /** 2026-11-21, như Asana: email đã có tài khoản thì vào thẳng dự án, có email và dòng "added" ở Inbox; chưa có thì lời mời như cũ. */
    public function test_inviting_an_existing_account_adds_them_right_away(): void
    {
        Mail::fake();
        $lan = User::factory()->create(['email' => 'lan@example.edu']);

        $this->actingAs($this->owner)->postJson($this->url('/invitations'), ['emails' => ['LAN@example.edu', 'new@example.edu'], 'role' => 'editor'])
            ->assertOk()->assertJsonPath('added.0.id', $lan->id)->assertJsonPath('added.0.role', 'editor')->assertJsonCount(1, 'invited');
        $this->assertSame(ProjectMember::EDITOR, $this->project->roleOf($lan));
        $this->assertDatabaseMissing('project_invitations', ['email' => 'lan@example.edu']);
        Mail::assertQueued(NotificationMail::class, fn ($m) => $m->hasTo('lan@example.edu') && $m->kind === 'added' && str_contains($m->subjectLine, 'added you to Team'));
        Mail::assertQueued(ProjectInvitationMail::class, fn ($m) => $m->hasTo('new@example.edu'));
        $this->postJson($this->url('/invitations'), ['emails' => ['lan@example.edu'], 'role' => 'viewer'])->assertJson(['skipped' => ['lan@example.edu']]);

        $row = collect(app(InboxService::class)->feed($lan))->firstWhere('type', 'added');
        $this->assertSame([$this->owner->name.' added you to this project as an Editor', 'Team', "/projects/{$this->project->id}"], [$row['text'], $row['title'], $row['url']]);
        app(AuditService::class)->batch(fn () => $this->project->delete()); // dự án vào Trash: dòng ẩn (link sẽ ra 404)
        $this->assertNull(collect(app(InboxService::class)->feed($lan))->firstWhere('type', 'added'));
    }

    public function test_a_locked_account_is_added_without_an_email(): void // BR16.03
    {
        Mail::fake();
        $locked = User::factory()->create(['email' => 'locked@example.edu']);
        $locked->forceFill(['is_locked' => true])->save();

        $this->actingAs($this->owner)->postJson($this->url('/invitations'), ['emails' => ['locked@example.edu'], 'role' => 'viewer'])
            ->assertOk()->assertJsonPath('added.0.id', $locked->id);
        Mail::assertNothingQueued();
    }

    /** 2026-11-21: thành viên tự rời dự án (việc về chưa giao như khi bị gỡ, Undo vào lại); Chủ dự án không rời được. */
    public function test_members_can_leave_a_project_but_the_owner_cannot(): void
    {
        $task = Task::create(['project_id' => $this->project->id, 'creator_id' => $this->owner->id, 'assignee_id' => $this->editor->id, 'title' => 'P', 'status' => Task::TODO]);
        InboxNotification::send($this->editor->id, 'added', null, $this->owner->id, ['project_id' => $this->project->id, 'project' => 'Team', 'role' => 'editor']);

        $this->actingAs($this->owner)->deleteJson($this->url('/membership'))->assertJsonValidationErrors('member');
        $this->actingAs(User::factory()->create())->deleteJson($this->url('/membership'))->assertForbidden();

        $batch = $this->actingAs($this->editor)->deleteJson($this->url('/membership'))->assertOk()->json('batch_id');
        $this->assertNull($this->project->roleOf($this->editor));
        $this->assertNull($task->fresh()->assignee_id);
        $this->assertNull(collect(app(InboxService::class)->feed($this->editor))->firstWhere('type', 'added')); // dòng của dự án đã rời ẩn đi
        $this->actingAs($this->editor)->get($this->url())->assertForbidden();
        $this->postJson("/undo/$batch")->assertForbidden(); // rời rồi thì không tự vào lại được (BR03.04); Chủ dự án thêm lại
    }

    /** Rà soát L4: hai request chấp nhận cùng lúc: request sau gặp khóa duy nhất, vẫn vào dự án thay vì lỗi 500. */
    public function test_accepting_an_invite_twice_at_once_does_not_fail(): void
    {
        $token = $this->actingAs($this->owner)->postJson($this->url('/invite-link'), ['role' => 'viewer', 'action' => 'on'])->json('url');
        $joiner = User::factory()->create();
        // Request kia chèn dòng thành viên ngay sau khi request này kiểm trạng thái
        ProjectMember::creating(function (ProjectMember $m) use ($joiner) {
            if ($m->user_id === $joiner->id && ! ProjectMember::where('user_id', $joiner->id)->exists()) {
                DB::table('project_members')->insert(['project_id' => $m->project_id, 'user_id' => $joiner->id, 'role' => 'viewer']);
            }
        });

        $this->actingAs($joiner)->post($token)->assertRedirect(route('projects.show', $this->project));
    }
}
