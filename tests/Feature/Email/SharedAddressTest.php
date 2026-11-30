<?php

namespace Tests\Feature\Email;

use App\Mail\NotificationMail;
use App\Models\InboundEmail;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\UserEmail;
use App\Services\ProjectService;
use App\Support\MailAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\SignedMail;
use Tests\TestCase;

/** Địa chỉ chung `x@` / `x+p{id}@` (Email forwarding kiểu Asana, kế hoạch 2026-11-28 bước 2; Q4, Q5, Q6, Q8). */
class SharedAddressTest extends TestCase
{
    use RefreshDatabase;

    const KEY = 'test-signing-key';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.inbound_email.signing_key' => self::KEY, 'services.inbound_email.domain' => 'in.kairo.test', 'services.inbound_email.shared' => 'x']);
        Storage::fake('local');
        Mail::fake();
        $this->app->instance(MailAuth::class, SignedMail::trust());
        $this->me = User::factory()->create(['email' => 'me@gmail.com']);
    }

    /**
     * Thư gốc tới $to do $from gửi, qua URL `mime`; $signed: có chữ ký DKIM thật của tên miền From. Ô To mặc định là $to;
     * $over: 'To', 'Cc', 'subject', 'd' (tên miền ký khác), 'tamper' (sửa thân sau khi ký).
     */
    private function send(string $to, string $from = 'me@gmail.com', bool $signed = true, array $over = []): TestResponse
    {
        $ts = (string) now()->timestamp;
        $token = Str::random(50);
        $headers = ['From' => "Someone <$from>", 'To' => $over['To'] ?? $to] + (isset($over['Cc']) ? ['Cc' => $over['Cc']] : [])
            + ['Subject' => $over['subject'] ?? 'Lab report', 'Date' => now()->toRfc2822String()];
        $raw = $signed ? SignedMail::raw($headers, d: $over['d'] ?? null) : SignedMail::unsigned($headers);

        return $this->post('/webhooks/inbound-email/mime', [
            'recipient' => $to, 'sender' => $from, 'body-mime' => isset($over['tamper']) ? str_replace('Hello', 'Hellp', $raw) : $raw,
            'timestamp' => $ts, 'token' => $token, 'signature' => hash_hmac('sha256', $ts.$token, self::KEY),
        ])->assertOk();
    }

    private function project(string $myRole = ProjectMember::OWNER): Project
    {
        $project = app(ProjectService::class)->create($myRole === ProjectMember::OWNER ? $this->me : User::factory()->create(), 'Thesis');
        $myRole === ProjectMember::OWNER || $project->members()->create(['user_id' => $this->me->id, 'role' => $myRole]);

        return $project;
    }

    private function member(Project $project, string $role, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $project->members()->create(['user_id' => $user->id, 'role' => $role]);

        return $user;
    }

    public function test_the_shared_address_knows_me_by_my_account_email_or_a_confirmed_other_email(): void
    {
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'me@uit.edu.vn', 'verified_at' => now()]);

        $this->send('X@in.kairo.test');
        $this->send('x@in.kairo.test', 'Me@UIT.edu.vn');

        $tasks = Task::where('source', 'email')->get();
        $this->assertCount(2, $tasks);
        $this->assertTrue($tasks->every(fn ($t) => $t->assignee_id === $this->me->id && $t->creator_id === $this->me->id && ! $t->project_id));
        $this->assertSame(['x@in.kairo.test', 'x@in.kairo.test'], InboundEmail::pluck('recipient')->all());
    }

    public function test_an_unsigned_or_forged_email_is_dropped_without_a_reply(): void
    {
        $this->send('x@in.kairo.test', signed: false);
        $this->send('x@in.kairo.test', over: ['d' => 'evil.example']);
        $this->send('x@in.kairo.test', over: ['tamper' => true]);

        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);
        Mail::assertNothingQueued();
    }

    public function test_kairo_must_be_in_to_or_cc_so_a_mail_someone_else_received_cannot_be_sent_on(): void
    {
        $project = $this->project();
        $address = "x+p{$project->id}@in.kairo.test";

        // Q12: thư mình gửi bạn, bạn gửi lại tới Kairo (phong bì đổi, chữ ký vẫn đạt); Bcc; thư gửi x@ bị đẩy sang dự án
        $this->send('x@in.kairo.test', over: ['To' => 'friend@gmail.com']);
        $this->send($address, over: ['To' => 'friend@gmail.com', 'Cc' => 'x@in.kairo.test']);

        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);
        Mail::assertNothingQueued(); // không xác thực được: bỏ im lặng, không gửi thư hướng dẫn
        // Cc địa chỉ dự án khi gửi cho người khác thì được
        $this->send($address, over: ['To' => 'friend@gmail.com', 'Cc' => $address]);
        $this->assertSame($project->id, Task::sole()->project_id);
    }

    public function test_an_unconfirmed_account_email_is_not_recognized_until_confirmed(): void
    {
        $this->me->forceFill(['email_verified_at' => null])->save(); // Q13: tài khoản tự đăng ký (email chưa ai xác nhận)

        $this->send('x@in.kairo.test');
        $this->assertSame(0, Task::count());
        Mail::assertQueued(NotificationMail::class, fn ($m) => $m->kind === 'email-not-recognized' && $m->hasTo('me@gmail.com'));

        $this->me->markEmailAsVerified();
        $this->send('x@in.kairo.test');
        $this->assertSame($this->me->id, Task::sole()->assignee_id);
    }

    public function test_an_unconfirmed_other_email_or_a_locked_account_is_not_recognized(): void
    {
        UserEmail::forceCreate(['user_id' => $this->me->id, 'email' => 'pending@uit.edu.vn']);
        User::factory()->create(['email' => 'locked@gmail.com', 'is_locked' => true]);

        $this->send('x@in.kairo.test', 'pending@uit.edu.vn');
        $this->send('x@in.kairo.test', 'locked@gmail.com');

        $this->assertSame(0, Task::count());
        // chưa xác minh: báo cách thêm email; tài khoản khóa: im lặng
        Mail::assertQueued(NotificationMail::class, fn ($m) => $m->kind === 'email-not-recognized' && $m->hasTo('pending@uit.edu.vn'));
        Mail::assertQueuedCount(1);
    }

    public function test_a_stranger_gets_at_most_five_how_to_replies_a_day(): void
    {
        foreach (range(1, 7) as $i) {
            $this->send('x@in.kairo.test', 'stranger@gmail.com', over: ['subject' => "Try $i"]);
        }

        Mail::assertQueuedCount(5);
        $this->assertSame(0, Task::count());
        $this->travel(25)->hours();
        $this->send('x@in.kairo.test', 'stranger@gmail.com');
        Mail::assertQueuedCount(6);
    }

    public function test_the_project_address_adds_to_the_project_and_assigns_the_first_known_person_in_to(): void
    {
        $project = $this->project();
        $editor = $this->member($project, ProjectMember::EDITOR, 'ta@uit.edu.vn');
        $address = "x+p{$project->id}@in.kairo.test";

        $this->send($address, over: ['To' => "Nobody <nobody@nowhere.org>, $address, TA <TA@uit.edu.vn>, me@gmail.com", 'subject' => 'For the TA']);

        $task = Task::where('title', 'For the TA')->sole();
        $this->assertSame([$project->id, $editor->id, $this->me->id], [$task->project_id, $task->assignee_id, $task->assigned_by]);
        $this->assertNotNull($task->my_position); // vào My tasks của người được giao
        $this->assertTrue(InboxNotification::where(['user_id' => $editor->id, 'type' => 'assigned', 'task_id' => $task->id])->exists());
    }

    public function test_a_viewer_a_stranger_or_nobody_in_to_leaves_the_task_unassigned(): void
    {
        $project = $this->project(ProjectMember::EDITOR);
        $this->member($project, ProjectMember::VIEWER, 'viewer@uit.edu.vn');
        User::factory()->create(['email' => 'outsider@uit.edu.vn']);
        $this->member($project, ProjectMember::EDITOR, 'later@uit.edu.vn');
        $address = "x+p{$project->id}@in.kairo.test";

        // người đầu tiên có tài khoản quyết định: không giao được thì thôi, không xét người sau
        $this->send($address, over: ['To' => 'viewer@uit.edu.vn, later@uit.edu.vn', 'Cc' => $address, 'subject' => 'A']);
        $this->send($address, over: ['To' => 'outsider@uit.edu.vn', 'Cc' => $address, 'subject' => 'B']);
        $this->send($address, over: ['subject' => 'C']);

        $this->assertSame([null], Task::where('source', 'email')->pluck('assignee_id')->unique()->values()->all());
        $this->assertSame(3, $project->tasks()->count());
    }

    public function test_the_plain_shared_address_ignores_to(): void
    {
        $other = User::factory()->create(['email' => 'friend@gmail.com']);

        $this->send('x@in.kairo.test', over: ['To' => 'friend@gmail.com', 'Cc' => 'x@in.kairo.test']);

        $this->assertSame($this->me->id, Task::sole()->assignee_id); // BR02.09: việc cá nhân chỉ của mình
        $this->assertFalse(Task::where('assignee_id', $other->id)->exists());
    }

    public function test_a_project_i_cannot_add_to_sends_the_task_to_my_tasks(): void
    {
        $project = $this->project(ProjectMember::VIEWER);
        $this->member($project, ProjectMember::EDITOR, 'ta@uit.edu.vn');

        $this->send("x+p{$project->id}@in.kairo.test", over: ['To' => 'ta@uit.edu.vn', 'Cc' => "x+p{$project->id}@in.kairo.test"]);

        $task = Task::sole();
        $this->assertSame([null, $this->me->id], [$task->project_id, $task->assignee_id]);
        $this->assertTrue(InboxNotification::where(['user_id' => $this->me->id, 'type' => 'email_issue'])->exists());
    }

    public function test_the_token_address_still_works_for_auto_forwarded_mail_without_a_signature(): void
    {
        $this->send($this->me->inbox_token.'@in.kairo.test', 'teacher@school.edu', signed: false);

        $this->assertSame($this->me->id, Task::sole()->assignee_id);
    }
}
