<?php

namespace Tests\Feature\Notifications;

use App\Mail\NotificationMail;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CommentService;
use App\Services\ProjectService;
use Illuminate\Support\Facades\Mail;

/**
 * Email @mention và trả lời: UC12.02 bước 4 (BR09.01, BR12.02, BR16.01). Mọi người trong test không bật email buổi sáng.
 * $owner tạo dự án và việc, $assignee được giao, $talker bình luận trước, $bystander chỉ là thành viên,
 * $author viết bình luận mới, $viewer là Chỉ xem.
 */
class MentionsTest extends NotificationTestCase
{
    private User $owner;

    private User $assignee;

    private User $talker;

    private User $bystander;

    private User $author;

    private User $viewer;

    private Project $project;

    private Task $task;

    private CommentService $comments;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->assignee, $this->talker, $this->bystander, $this->author, $this->viewer] = array_map(fn () => $this->person(), range(1, 6));
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        foreach ([$this->assignee, $this->talker, $this->bystander, $this->author] as $user) {
            $this->project->members()->create(['user_id' => $user->id, 'role' => ProjectMember::EDITOR]);
        }
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->task = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->assignee->id, 'project_id' => $this->project->id, 'title' => 'Essay', 'status' => Task::TODO]);
        $this->comments = app(CommentService::class);
    }

    /** Chạy lúc $time rồi trả về email @mention đã gửi theo người nhận; làm sạch hộp thư giả sau mỗi lần. */
    private function deliver(string $time): array
    {
        $this->at($time);
        $this->runScheduler();
        $sent = [];
        foreach ($this->sent('mentions') as $mail) {
            foreach ($mail->to as $to) {
                $sent[$to['address']] = $mail;
            }
        }
        Mail::fake();

        return $sent;
    }

    private function receivers(array $sent): array
    {
        $names = ['owner' => $this->owner, 'assignee' => $this->assignee, 'talker' => $this->talker, 'bystander' => $this->bystander, 'author' => $this->author, 'viewer' => $this->viewer];

        return array_keys(array_filter($names, fn ($u) => isset($sent[$u->email])));
    }

    public function test_task_comment_reaches_assignee_creator_earlier_commenters_and_mentioned(): void // BR09.01
    {
        $this->at('2026-11-05 07:00');
        $this->comments->add($this->task, $this->talker, 'earlier', []);
        $this->deliver('2026-11-05 08:00'); // làm sạch lần đầu: hai email của bình luận trên

        $this->at('2026-11-05 09:30');
        $this->comments->add($this->task, $this->author, 'new comment', [$this->viewer->id]);
        $sent = $this->deliver('2026-11-05 10:00');

        $this->assertEqualsCanonicalizing(['owner', 'assignee', 'talker', 'viewer'], $this->receivers($sent));
    }

    public function test_new_message_reaches_every_member_and_replies_reach_involved_people_only(): void // BR09.01
    {
        $this->at('2026-11-05 09:00');
        $message = $this->comments->send($this->project, $this->owner, 'Plan', 'message-body', []);
        $this->assertEqualsCanonicalizing(['assignee', 'talker', 'bystander', 'author', 'viewer'], $this->receivers($this->deliver('2026-11-05 09:00')));

        $this->at('2026-11-05 11:00');
        $this->comments->add($message, $this->assignee, 'first reply', []);
        $this->assertSame(['owner'], $this->receivers($this->deliver('2026-11-05 11:00'))); // người viết message

        $this->at('2026-11-05 13:00');
        $this->comments->add($message, $this->talker, 'second reply', [$this->bystander->id]);
        $this->assertEqualsCanonicalizing(['owner', 'assignee', 'bystander'], $this->receivers($this->deliver('2026-11-05 13:00'))); // người viết message, người đã trả lời, người được nhắc
    }

    public function test_at_most_once_every_two_hours_and_waiting_items_come_together(): void // BR12.02
    {
        $this->at('2026-11-05 09:00');
        $this->comments->add($this->task, $this->author, 'first-comment', []);
        $sent = $this->deliver('2026-11-05 09:00');
        $this->assertNotEmpty($sent);
        $this->assertSame('2026-11-05 02:00:00', $this->assignee->fresh()->inbox_digest_sent_at->toDateTimeString()); // UTC

        $this->at('2026-11-05 10:30');
        $this->comments->add($this->task, $this->author, 'second-comment', []);
        $this->assertSame([], $this->receivers($this->deliver('2026-11-05 10:30')));
        $this->at('2026-11-05 10:59');
        $this->comments->add($this->task, $this->author, 'third-comment', []);
        $this->assertSame([], $this->receivers($this->deliver('2026-11-05 10:59')));

        $mail = $this->deliver('2026-11-05 11:00')[$this->assignee->email];
        $mail->assertSeeInText('second-comment');
        $mail->assertSeeInText('third-comment');
        $mail->assertDontSeeInText('first-comment');
    }

    public function test_after_hours_and_days_off_wait_for_the_next_working_hours(): void // BR12.02
    {
        $this->at('2026-11-06 18:00'); // thứ Sáu sau giờ làm
        $this->comments->add($this->task, $this->author, 'friday-evening', []);
        foreach (['2026-11-06 18:00', '2026-11-07 10:00', '2026-11-08 10:00', '2026-11-09 07:59'] as $time) {
            $this->assertSame([], $this->receivers($this->deliver($time)), $time);
        }

        $this->assertContains('assignee', $this->receivers($this->deliver('2026-11-09 08:00')));
    }

    public function test_deleted_removed_and_hidden_items_are_not_sent(): void // BR09.01
    {
        $this->at('2026-11-05 07:00');
        $gone = $this->comments->add($this->task, $this->author, 'deleted-comment', []);
        $this->comments->delete($gone);
        $message = $this->comments->send($this->project, $this->author, 'Deleted message', 'deleted-message', [$this->assignee->id]);
        $this->comments->add($message, $this->talker, 'deleted-reply', []);
        $this->comments->delete($message); // kèm trả lời

        $personal = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->assignee->id, 'project_id' => $this->project->id, 'title' => 'Moved', 'status' => Task::TODO]);
        $this->comments->add($personal, $this->author, 'hidden-comment', []);
        $personal->update(['project_id' => null]); // về "Only me": bình luận ẩn

        $trashed = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->assignee->id, 'project_id' => $this->project->id, 'title' => 'Trashed', 'status' => Task::TODO]);
        $this->comments->add($trashed, $this->author, 'trashed-comment', []);
        app(AuditService::class)->batch(fn () => $trashed->delete());

        $this->comments->add($this->task, $this->author, 'mention-of-a-former-member', [$this->talker->id]);
        $this->project->members()->where('user_id', $this->talker->id)->delete(); // rời dự án sau khi được nhắc
        $this->comments->add($this->task, $this->assignee, 'own-comment', []);

        $sent = $this->deliver('2026-11-05 08:00');

        $this->assertEqualsCanonicalizing(['owner', 'assignee', 'author'], $this->receivers($sent)); // author đã bình luận trước own-comment
        foreach ($sent as $mail) {
            foreach (['deleted-comment', 'deleted-message', 'deleted-reply', 'hidden-comment', 'trashed-comment'] as $text) {
                $mail->assertDontSeeInText($text);
            }
        }
        $sent[$this->owner->email]->assertSeeInText('own-comment');
        $sent[$this->author->email]->assertSeeInText('own-comment');
        $sent[$this->assignee->email]->assertDontSeeInText('own-comment'); // tác giả không tự nhận
    }

    public function test_switch_off_and_locked_accounts_get_nothing(): void // BR16.01
    {
        $this->assignee->update(['mention_digest' => false, 'email_comments' => false]); // Đợt 26: bình luận có công tắc riêng
        $this->owner->forceFill(['is_locked' => true])->save();
        $this->at('2026-11-05 07:00');
        $this->comments->add($this->task, $this->author, 'hello', [$this->viewer->id]);
        $sent = $this->deliver('2026-11-05 08:00');

        $this->assertSame(['viewer'], $this->receivers($sent));
    }

    public function test_a_failed_email_is_retried_without_losing_the_items(): void // UC12.02 4a
    {
        $this->at('2026-11-05 07:00');
        $this->comments->add($this->task, $this->author, 'will-be-retried', []);
        $fake = $this->mailFailsFor($this->assignee);

        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        $this->assertNull($this->assignee->fresh()->inbox_digest_sent_at);
        $this->assertNotNull($this->owner->fresh()->inbox_digest_sent_at); // người khác vẫn nhận

        $fake->failing = false;
        $this->at('2026-11-05 08:01');
        $this->runScheduler();
        $this->assertCount(1, $fake->sent(NotificationMail::class, fn ($m) => $m->kind === 'mentions' && $m->hasTo($this->assignee->email)));
    }
}
