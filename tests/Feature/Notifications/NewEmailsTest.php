<?php

namespace Tests\Feature\Notifications;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\CommentService;
use App\Services\ProjectService;
use Illuminate\Support\Facades\Mail;

/**
 * Đợt 26, như Email notifications của Asana: When work is assigned to you, When work you assigned is completed (đi trong
 * email gom cùng @mention), When comments or messages are posted (công tắc riêng với @mention), Weekly overdue tasks.
 */
class NewEmailsTest extends NotificationTestCase
{
    private User $owner;

    private User $mate;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->mate] = [$this->person(), $this->person()];
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->mate->id, 'role' => ProjectMember::EDITOR]);
    }

    /** Email gom gửi cho $user lúc $time (giờ địa phương), rồi làm sạch hộp thư giả. */
    private function digestFor(User $user, string $time): ?array
    {
        $this->at($time);
        $this->runScheduler();
        $mail = $this->sent('mentions', $user)->first();
        Mail::fake();

        return $mail?->data['lines'];
    }

    public function test_assigned_and_completed_work_arrive_in_the_digest_and_follow_their_switches(): void
    {
        $this->at('2026-11-05 07:00'); // trước giờ được gửi
        $task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Slides', 'status' => Task::TODO]);
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['assignee_id' => $this->mate->id])->assertOk();

        $this->assertSame(['"Slides"'], array_map(fn ($l) => strstr(strstr($l, '"'), ' in', true), $this->digestFor($this->mate, '2026-11-05 08:00') ?? []));
        $this->assertNull($this->digestFor($this->owner, '2026-11-05 08:00')); // người giao không nhận

        $this->at('2026-11-05 09:00');
        $this->actingAs($this->mate)->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertOk(); // việc được giao là Pending (BR03)
        $this->actingAs($this->mate)->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk();
        $lines = $this->digestFor($this->owner, '2026-11-05 10:00');
        $this->assertStringContainsString($this->mate->name.' completed "Slides"', $lines[0] ?? '');

        // Tắt công tắc thì không có dòng đó
        $this->owner->update(['email_completed' => false]);
        $this->at('2026-11-05 13:00');
        $this->actingAs($this->mate)->patchJson("/tasks/$task->id/status", ['action' => 'reopen'])->assertOk();
        $this->actingAs($this->mate)->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk();
        $this->assertNull($this->digestFor($this->owner, '2026-11-05 14:00'));
    }

    public function test_comments_and_mentions_have_their_own_switches(): void
    {
        $task = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Essay', 'status' => Task::TODO]);
        $this->at('2026-11-05 07:00');
        $comments = app(CommentService::class);
        $comments->add($task, $this->mate, 'plain comment', []);
        $comments->add($task, $this->mate, 'hey you', [$this->owner->id]);

        $this->owner->update(['email_comments' => false]); // chỉ còn @mention
        $lines = $this->digestFor($this->owner, '2026-11-05 08:00');
        $this->assertCount(1, $lines);
        $this->assertStringContainsString('mentioned you', $lines[0]);
    }

    public function test_weekly_overdue_goes_once_a_week_and_only_when_something_is_overdue(): void
    {
        $this->me->update(['weekly_overdue' => true]);
        $this->task('Late essay', '2026-11-03T10:00');
        $this->task('Not yet', '2026-11-20T10:00');

        $this->at('2026-11-05 07:59'); // trước giờ được gửi
        $this->runScheduler();
        $this->assertCount(0, $this->sent('weekly', $this->me));

        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        $this->runScheduler();
        $mails = $this->sent('weekly', $this->me);
        $this->assertCount(1, $mails);
        $this->assertSame('1 overdue task', $mails->first()->subjectLine);
        $this->assertStringContainsString('Late essay', $mails->first()->data['lines'][0]);

        Mail::fake();
        $this->at('2026-11-06 08:00'); // cùng tuần: không gửi lại
        $this->runScheduler();
        $this->assertCount(0, $this->sent('weekly', $this->me));
        $this->at('2026-11-09 08:00'); // thứ Hai tuần sau
        $this->runScheduler();
        $this->assertCount(1, $this->sent('weekly', $this->me));
    }
}
