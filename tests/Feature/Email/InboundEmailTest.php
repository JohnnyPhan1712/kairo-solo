<?php

namespace Tests\Feature\Email;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Field;
use App\Models\InboundEmail;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\ProjectService;
use App\Support\MailAuth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\SignedMail;
use Tests\TestCase;

/** Email thành việc qua webhook Mailgun: UC13.08 (BR13.10, BR16.01, NFR05, NFR08). */
class InboundEmailTest extends TestCase
{
    use RefreshDatabase;

    const KEY = 'test-signing-key';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.inbound_email.signing_key' => self::KEY, 'services.inbound_email.domain' => 'in.kairo.test']);
        Storage::fake('local');
        $this->app->instance(MailAuth::class, SignedMail::trust());
        $this->me = User::factory()->create();
    }

    private function address(?User $user = null): string
    {
        return ($user ?? $this->me)->inbox_token.'@in.kairo.test';
    }

    /** Một lần gọi webhook đã ký đúng kiểu Mailgun; $over ghi đè trường, $files là tệp attachment-N. Mặc định thư do chính mình gửi. */
    private function mail(array $over = [], array $files = []): TestResponse
    {
        $ts = $over['timestamp'] ?? (string) now()->timestamp;
        $token = $over['token'] ?? Str::random(50);
        $fields = $over + [
            'recipient' => $this->address(), 'sender' => 'dr.nguyen@example.edu', 'subject' => 'Project proposal feedback',
            'Message-Id' => '<'.Str::random(12).'@mail.example.edu>', 'body-plain' => 'Please revise section 3.',
            'timestamp' => $ts, 'token' => $token,
            'signature' => hash_hmac('sha256', (is_array($ts) ? '' : $ts).(is_array($token) ? '' : $token), self::KEY),
        ];
        // địa chỉ chung x@ / x+p{id}@: thư gốc có chữ ký DKIM thật của chính mình (BR13.11)
        if (is_string($fields['recipient']) && preg_match('/^x[+@]/i', $fields['recipient'])) {
            $fields['body-mime'] ??= SignedMail::raw(['From' => $this->me->email, 'To' => $fields['recipient'], 'Subject' => (string) $fields['subject']]);
        }

        return $this->call('POST', '/webhooks/inbound-email', $fields, [], $files);
    }

    private function tasksOf(User $user)
    {
        return Task::where('assignee_id', $user->id);
    }

    public function test_email_becomes_a_task_in_my_tasks_with_its_subject_body_and_sender(): void
    {
        $res = $this->mail(['stripped-text' => 'Revise section 3 by Friday.', 'body-plain' => "Revise section 3 by Friday.\n> quoted reply"]);

        $res->assertOk()->assertCookieMissing(config('session.cookie'));
        $task = $this->tasksOf($this->me)->sole();
        $this->assertSame(Task::TODO, $task->status);   // chốt 2026-11-04: tự chuyển tiếp là đã phân loại, không qua Inbox
        $this->assertSame('email', $task->source);
        $this->assertSame('Project proposal feedback', $task->title);
        $this->assertSame('Revise section 3 by Friday.', $task->description);   // bỏ phần trích dẫn khi nhà cung cấp tách sẵn
        $this->assertSame($this->me->id, $task->creator_id);
        $this->assertNull($task->project_id);
        $log = InboundEmail::sole();
        $this->assertSame([$this->me->id, $task->id, 'dr.nguyen@example.edu'], [$log->user_id, $log->task_id, $log->sender]);

        $this->assertNotNull($task->my_position);
        $section = $this->me->fields()->where('system_key', Field::SECTION)->sole();
        $this->assertSame($section->options[0]['id'], $task->field_values[$section->id]);   // section đầu của My tasks
        $this->assertSame($this->me->id, AuditLog::where(['auditable_type' => 'task', 'action' => 'created'])->sole()->user_id);
        $this->assertSame($this->me->id, $task->assigned_by);   // rà soát H1: người thực hiện qua AuditService::as(), không Auth::setUser
        $this->assertGuest();

        $this->actingAs($this->me)->get('/my-tasks')->assertOk()->assertSee('Project proposal feedback');
        // 2026-11-19: một dòng ở Activity báo việc đã vào My tasks, không phải mục cần xử lý
        $row = $this->get('/inbox')->assertOk()->viewData('rows')[0];
        $this->assertSame(['email_task', 'Project proposal feedback', "/my-tasks?task=$task->id"], [$row['type'], $row['title'], $row['url']]);
        $this->assertStringContainsString('became a task in My tasks', $row['text']);
    }

    // ---------- Địa chỉ dự án (chốt 2026-11-04) ----------

    private function project(string $role = ProjectMember::OWNER): Project
    {
        $owner = $role === ProjectMember::OWNER ? $this->me : User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Thesis');
        if ($role !== ProjectMember::OWNER) {
            ProjectMember::create(['project_id' => $project->id, 'user_id' => $this->me->id, 'role' => $role]);
        }

        return $project;
    }

    private function projectAddress(Project|string $project): string
    {
        return 'x+'.(is_string($project) ? $project : 'p'.$project->id).'@in.kairo.test';
    }

    #[DataProvider('editors')]
    public function test_project_address_adds_an_unassigned_task_to_that_project(string $role): void
    {
        $project = $this->project($role);
        Task::create(['title' => 'Earlier', 'creator_id' => $this->me->id, 'project_id' => $project->id, 'status' => Task::TODO, 'position' => 7]);

        $this->mail(['recipient' => strtoupper($this->projectAddress($project))])->assertOk();

        // N4 (chốt 2026-11-18): như Asana, việc chưa giao ở section đầu của dự án, không vào My tasks của ai
        $task = Task::where('source', 'email')->sole();
        $this->assertSame([Task::TODO, $project->id, null, $this->me->id], [$task->status, $task->project_id, $task->assignee_id, $task->creator_id]);
        $this->assertEquals(8, $task->position);
        $this->assertNull($task->my_position);
        $projectSection = $project->fields()->where('system_key', Field::SECTION)->sole();
        $mySection = $this->me->fields()->where('system_key', Field::SECTION)->sole();
        $this->assertSame($projectSection->options[0]['id'], $task->field_values[$projectSection->id]);
        $this->assertArrayNotHasKey($mySection->id, $task->field_values);
        $created = AuditLog::where(['auditable_type' => 'task', 'auditable_id' => $task->id, 'action' => 'created'])->sole();
        $this->assertSame($this->me->id, $created->user_id);
    }

    public static function editors(): array
    {
        return ['owner' => [ProjectMember::OWNER], 'editor' => [ProjectMember::EDITOR]];
    }

    public function test_a_project_address_i_cannot_use_puts_the_task_in_my_tasks(): void
    {
        $viewer = $this->project(ProjectMember::VIEWER);
        $archived = $this->project();
        $archived->forceFill(['archived_at' => now()])->save();
        $trashed = $this->project();
        app(AuditService::class)->batch(fn () => $trashed->delete());
        $stranger = app(ProjectService::class)->create(User::factory()->create(), 'Not mine');

        foreach ([$viewer, $archived, $trashed, $stranger, 'p999999', 'thesis', ''] as $to) {
            $this->mail(['recipient' => $this->projectAddress($to)])->assertOk();
        }

        $tasks = Task::where('source', 'email')->get();
        $this->assertCount(7, $tasks);   // email không bao giờ mất
        foreach ($tasks as $task) {
            $this->assertSame([Task::TODO, null, $this->me->id], [$task->status, $task->project_id, $task->assignee_id]);
            $this->assertNotNull($task->my_position);   // vào My tasks, section đầu
        }
        $this->assertSame(7, InboxNotification::where(['user_id' => $this->me->id, 'type' => 'email_issue'])->count());
        $this->assertSame(0, $stranger->tasks()->count());
    }

    public function test_inbox_row_shows_who_sent_the_email_and_why_it_went_to_my_tasks(): void
    {
        $this->mail(['recipient' => $this->projectAddress('p999999'), 'sender' => 'Dr. Nguyen <nguyen@uit.edu.vn>'])->assertOk();
        // thư đã xác thực: ghi email người gửi thật ở From, không ghi phong bì `sender` của Mailgun

        $row = $this->actingAs($this->me)->get('/inbox')->assertOk()->viewData('rows')[0];
        $this->assertSame('email_issue', $row['type']);
        $this->assertStringStartsWith('Email from '.$this->me->email.':', $row['text']);
        $this->assertStringEndsWith('can no longer add tasks, so it went to My tasks', $row['text']);
    }

    public function test_project_addresses_with_a_token_are_retired(): void
    {
        $project = $this->project();

        // Q11: thư tới `{token}+p{id}@` bỏ im lặng, kể cả token đúng; `nobody+p..` cũng vậy
        $this->mail(['recipient' => $this->me->inbox_token.'+p'.$project->id.'@in.kairo.test'])->assertOk();
        $this->mail(['recipient' => 'nobody+p'.$project->id.'@in.kairo.test'])->assertOk();

        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);
    }

    public function test_body_falls_back_to_plain_text_and_is_cut_to_fit_the_column(): void
    {
        $this->mail(['body-plain' => str_repeat('é', 40000)])->assertOk();   // 80.000 byte, hơn cột text
        $this->assertLessThanOrEqual(65535, strlen($this->tasksOf($this->me)->sole()->description));

        $this->mail(['Message-Id' => '<html-only@x>', 'body-plain' => '', 'body-html' => '<p>Hello &amp; <b>world</b></p>'])->assertOk();
        $this->assertSame('Hello & world', Task::latest('id')->first()->description);
    }

    #[DataProvider('subjects')]
    public function test_subject_loses_reply_and_forward_prefixes(string $subject, string $title): void
    {
        $this->mail(['subject' => $subject])->assertOk();

        $this->assertSame($title, $this->tasksOf($this->me)->sole()->title);
    }

    public static function subjects(): array
    {
        return [
            'one prefix' => ['Re: Scholarship form', 'Scholarship form'],
            'stacked, any case' => ['RE: Fwd: fw:  Scholarship form', 'Scholarship form'],
            'no space' => ['Fwd:Scholarship form', 'Scholarship form'],
            'only a prefix' => ['Re:', 'No subject'],
            'empty' => ['', 'No subject'],
            'blank' => ["  \n ", 'No subject'],
            'word that starts with re' => ['Refund policy', 'Refund policy'],
            'prefix in the middle stays' => ['Plan Re: budget', 'Plan Re: budget'],
            'header line breaks' => ["Exam\r\n schedule", 'Exam schedule'],
        ];
    }

    public function test_long_subject_is_cut_to_the_title_limit(): void
    {
        $this->mail(['subject' => str_repeat('a', 400)])->assertOk();

        $this->assertSame(255, mb_strlen($this->tasksOf($this->me)->sole()->title));
    }

    // ---------- BR13.10 chống trùng ----------

    public function test_same_message_id_twice_makes_one_task(): void
    {
        $id = '<same@mail.example.edu>';
        $this->mail(['Message-Id' => $id])->assertOk();
        $this->mail(['Message-Id' => $id])->assertOk();   // Mailgun gửi lại bằng token mới

        $this->assertSame(1, $this->tasksOf($this->me)->count());
        $this->assertSame(1, InboundEmail::count());
    }

    public function test_same_message_id_to_two_people_makes_a_task_for_each(): void
    {
        $other = User::factory()->create();
        $id = '<both@mail.example.edu>';
        $this->mail(['Message-Id' => $id])->assertOk();
        $this->mail(['Message-Id' => $id, 'recipient' => $this->address($other)])->assertOk();

        $this->assertSame(1, $this->tasksOf($this->me)->count());
        $this->assertSame(1, $this->tasksOf($other)->count());
    }

    public function test_a_request_that_loses_the_race_hits_the_unique_key_and_is_skipped(): void
    {
        // Yêu cầu kia đã ghi bản ghi email nhưng chưa tạo việc: yêu cầu này vướng khóa duy nhất
        InboundEmail::create(['user_id' => $this->me->id, 'message_id' => '<race@x>', 'received_at' => now()]);

        $this->mail(['Message-Id' => '<race@x>'])->assertOk();

        $this->assertSame(0, Task::count());
        $this->assertSame(1, InboundEmail::count());
    }

    public function test_the_email_record_is_written_first_without_a_check_before_it(): void
    {
        $queries = [];
        DB::listen(function ($q) use (&$queries) {
            $queries[] = $q->sql;
        });

        $this->mail()->assertOk();

        $mine = array_values(array_filter($queries, fn ($sql) => str_contains($sql, 'inbound_emails') || str_starts_with($sql, 'insert into `tasks`')));
        $this->assertStringStartsWith('insert into `inbound_emails`', $mine[0]);   // không có select kiểm trước (chống chạy đua)
        $this->assertStringStartsWith('insert into `tasks`', $mine[1]);
        $this->assertStringContainsString('update `inbound_emails`', $mine[2]);
    }

    public function test_message_id_that_is_too_long_or_missing_still_dedupes(): void
    {
        $long = '<'.str_repeat('x', 400).'@mail.example.edu>';
        $this->mail(['Message-Id' => $long])->assertOk();
        $this->mail(['Message-Id' => $long])->assertOk();
        $same = ['Message-Id' => '', 'subject' => 'No id', 'body-plain' => 'same body'];
        $this->mail($same)->assertOk();
        $this->mail($same)->assertOk();

        $this->assertSame(2, $this->tasksOf($this->me)->count());
    }

    public function test_a_failure_rolls_everything_back_and_a_retry_still_works(): void
    {
        $this->mock(DocumentService::class, fn ($m) => $m->shouldReceive('upload')->andThrow(new RuntimeException('disk full')));
        $fields = ['token' => 'retry-token', 'timestamp' => (string) now()->timestamp, 'Message-Id' => '<retry@x>', 'attachment-count' => '1'];
        $files = ['attachment-1' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')];

        $this->mail($fields, $files)->assertStatus(500);
        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);

        // Mailgun gửi lại đúng yêu cầu cũ (cùng token): token không bị đốt bởi lần lỗi
        $this->mail(['attachment-count' => '0'] + $fields)->assertOk();
        $this->assertSame(1, $this->tasksOf($this->me)->count());
    }

    // ---------- BR16.01 và người nhận ----------

    public function test_locked_account_is_skipped_with_200(): void
    {
        $this->me->forceFill(['is_locked' => true])->save();

        $this->mail()->assertOk();

        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);
    }

    public function test_unknown_or_malformed_address_is_skipped_with_200(): void
    {
        foreach (['', 'nobody@in.kairo.test', 'garbage', str_repeat('a', 40).'@in.kairo.test'] as $recipient) {
            $this->mail(['recipient' => $recipient])->assertOk();
        }
        $this->mail(['recipient' => strtoupper($this->address())])->assertOk();   // người gửi hay viết hoa địa chỉ

        $this->assertSame(1, Task::count());
    }

    // ---------- NFR05 xác thực ----------

    public function test_bad_signature_is_rejected_with_401(): void
    {
        $this->mail(['signature' => str_repeat('0', 64)])->assertUnauthorized();
        $this->mail(['signature' => ''])->assertUnauthorized();
        $this->mail(['token' => 'other'] + ['signature' => hash_hmac('sha256', now()->timestamp.'x', self::KEY)])->assertUnauthorized();

        $this->assertSame([0, 0], [Task::count(), InboundEmail::count()]);
    }

    public function test_odd_field_shapes_never_cause_a_500(): void
    {
        $this->mail(['signature' => ['x'], 'token' => ['y']])->assertUnauthorized();
        $this->mail(['timestamp' => ['1']])->assertUnauthorized();

        $this->mail(['subject' => ['a'], 'recipient' => ['b']])->assertOk();            // đã ký đúng nhưng trường lạ: bỏ qua
        $this->mail(['subject' => "Caf\xE9 \xFF broken", 'sender' => "a\xC3@x"])->assertOk();   // UTF-8 hỏng

        $this->assertSame(1, Task::count());
        $this->assertStringStartsWith('Caf', Task::sole()->title);
    }

    public function test_old_or_future_timestamp_is_rejected_with_401(): void
    {
        $this->mail(['timestamp' => (string) now()->subSeconds(301)->timestamp])->assertUnauthorized();
        $this->mail(['timestamp' => (string) now()->addSeconds(301)->timestamp])->assertUnauthorized();
        $this->mail(['timestamp' => 'yesterday'])->assertUnauthorized();
        $this->mail(['timestamp' => (string) now()->subSeconds(200)->timestamp])->assertOk();   // còn trong cửa sổ

        $this->assertSame(1, Task::count());
    }

    public function test_a_token_already_used_is_rejected_with_401(): void
    {
        $this->mail(['token' => 'one-time'])->assertOk();
        $this->mail(['token' => 'one-time'])->assertUnauthorized();   // cùng token, chữ ký vẫn đúng: bị chặn vì phát lại

        $this->assertSame(1, Task::count());
    }

    public function test_without_a_signing_key_nothing_is_accepted(): void
    {
        config(['services.inbound_email.signing_key' => null]);

        $this->mail()->assertUnauthorized();
        $this->mail(['signature' => hash_hmac('sha256', now()->timestamp.'tok', ''), 'token' => 'tok'])->assertUnauthorized();

        $this->assertSame(0, Task::count());
    }

    public function test_the_route_has_no_session_csrf_or_account_middleware(): void
    {
        $stack = function (string $uri, string $method) {
            $route = app('router')->getRoutes()->match(app('request')->create($uri, $method));

            return array_diff($route->gatherMiddleware(), $route->excludedMiddleware());
        };

        // Nhóm web mang session, CSRF và EnsureAccountActive: trang thường có, webhook không có gì
        $this->assertContains('web', $stack('/inbox', 'GET'));
        $this->assertSame([], $stack('/webhooks/inbound-email', 'POST'));
    }

    // ---------- Tệp đính kèm ----------

    public function test_valid_files_are_kept_and_bad_ones_are_dropped_but_the_task_is_still_made(): void
    {
        $res = $this->mail(['attachment-count' => '4'], [
            'attachment-1' => UploadedFile::fake()->create('form.pdf', 120, 'application/pdf'),
            'attachment-2' => UploadedFile::fake()->create('setup.exe', 10),                       // sai loại
            'attachment-3' => UploadedFile::fake()->create('video.mp4', 102405, 'video/mp4'),      // hơn 100 MB
            'attachment-4' => UploadedFile::fake()->create('guide.docx', 30),
        ]);

        $res->assertOk();
        $task = $this->tasksOf($this->me)->sole();
        $files = Attachment::where('attachable_id', $task->id)->where('attachable_type', 'task')->orderBy('id')->get();
        $this->assertSame(['form.pdf', 'guide.docx'], $files->pluck('name')->all());
        $this->assertSame($this->me->id, $files[0]->creator_id);
        Storage::disk('local')->assertExists($files[0]->path);
    }

    public function test_a_raw_mime_email_gives_its_subject_text_and_attachments(): void
    {
        $part = fn (string $head, string $body) => "--b\r\n$head\r\n\r\n$body\r\n";
        $raw = SignedMail::unsigned(['From' => 'Dr <dr@uit.edu.vn>', 'To' => $this->address(), 'MIME-Version' => '1.0',
            'Subject' => '=?UTF-8?B?'.base64_encode('Góp ý đề cương').'?=', 'Content-Type' => 'multipart/mixed; boundary="b"'],
            $part("Content-Type: text/plain; charset=utf-8\r\nContent-Transfer-Encoding: 8bit", 'Sửa mục 3.')
            .$part("Content-Type: application/pdf; name=\"form.pdf\"\r\nContent-Disposition: attachment; filename=\"form.pdf\"\r\nContent-Transfer-Encoding: base64",
                base64_encode("%PDF-1.4\n%%EOF\n"))
            .$part("Content-Type: application/octet-stream\r\nContent-Disposition: attachment; filename=\"setup.exe\"", 'MZ')."--b--\r\n");
        $before = glob(sys_get_temp_dir().'/kairo-mail-*') ?: [];

        $this->mail(['body-mime' => $raw, 'subject' => 'ignored', 'body-plain' => 'ignored'])->assertOk();

        $task = $this->tasksOf($this->me)->sole();
        $this->assertSame(['Góp ý đề cương', 'Sửa mục 3.'], [$task->title, $task->description]);
        $files = Attachment::where('attachable_id', $task->id)->where('attachable_type', 'task')->get();
        $this->assertSame(['form.pdf'], $files->pluck('name')->all()); // .exe bị bỏ như tệp Mailgun gửi
        Storage::disk('local')->assertExists($files[0]->path);
        $this->assertSame($before, glob(sys_get_temp_dir().'/kairo-mail-*') ?: []); // tệp tạm đã xóa
        // HTML-only: bỏ thẻ
        $html = SignedMail::unsigned(['From' => 'dr@uit.edu.vn', 'To' => $this->address(), 'Content-Type' => 'text/html; charset=utf-8'], '<p>Hello &amp; <b>world</b></p>');
        $this->mail(['body-mime' => $html])->assertOk();
        $this->assertSame('Hello & world', Task::latest('id')->first()->description);
    }

    public function test_a_failure_while_reading_the_raw_email_keeps_the_token_and_leaves_no_temp_file(): void
    {
        $this->app->instance(MailAuth::class, new MailAuth(fn () => throw new RuntimeException('DNS down')));
        $raw = SignedMail::raw(['From' => $this->me->email, 'To' => 'x@in.kairo.test', 'Content-Type' => 'multipart/mixed; boundary="b"'],
            "--b\r\nContent-Type: text/plain\r\n\r\nHi\r\n--b\r\nContent-Type: application/pdf\r\nContent-Disposition: attachment; filename=\"a.pdf\"\r\n\r\n%PDF-1.4\r\n--b--\r\n");
        $over = ['recipient' => 'x@in.kairo.test', 'body-mime' => $raw, 'timestamp' => (string) now()->timestamp, 'token' => Str::random(50)];
        $before = glob(sys_get_temp_dir().'/kairo-mail-*') ?: [];

        $this->withoutExceptionHandling();
        try {
            $this->mail($over);
            $this->fail('expected the DNS error');
        } catch (RuntimeException) {
        }
        $this->assertSame($before, glob(sys_get_temp_dir().'/kairo-mail-*') ?: []);

        // Mailgun gửi lại đúng yêu cầu đó: token chưa bị đốt
        $this->app->instance(MailAuth::class, SignedMail::trust());
        $this->mail($over)->assertOk();
        $this->assertSame('Hi', Task::where('source', 'email')->sole()->description);
    }

    public function test_only_the_first_ten_attachments_are_read(): void
    {
        $files = [];
        for ($i = 1; $i <= 12; $i++) {
            $files["attachment-$i"] = UploadedFile::fake()->create("f$i.pdf", 5, 'application/pdf');
        }

        $this->mail(['attachment-count' => '12'], $files)->assertOk();

        $this->assertSame(10, Attachment::count());
    }
}
