<?php

namespace Tests\Feature\Tasks;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\EmailToTaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Chốt 2026-11-19: Inbox kiểu Asana (Activity, Bookmarks, Archive, @Mentioned), thông báo cho email, giao việc, bình luận, @mention, hết chặn. */
class InboxNotificationsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = $this->courseProject($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function rows(User $user): array
    {
        return collect($this->actingAs($user)->get('/inbox')->assertOk()->viewData('rows'))->keyBy('title')->all();
    }

    private function mail(string $recipient, string $subject, array $files = []): ?Task
    {
        return app(EmailToTaskService::class)->receive($recipient, '<'.$subject.'@x>', $subject, 'An <an@uit.edu.vn>', 'Body', $files);
    }

    /** Mỗi email một dòng: vào My tasks, vào dự án, địa chỉ dự án không dùng được (vào My tasks, kèm lý do); tệp bị bỏ thì nói số tệp. Dòng mới là chưa đọc. */
    public function test_each_forwarded_email_leaves_a_row_in_activity(): void
    {
        $address = EmailToTaskService::address($this->editor);
        $mine = $this->mail($address, 'Fwd: Quote Q4', [UploadedFile::fake()->create('ok.pdf', 10), UploadedFile::fake()->create('run.exe', 10)]);
        $this->mail(EmailToTaskService::address($this->editor, $this->project), 'Spec');
        $this->project->update(['archived_at' => now()]);
        $late = $this->mail(EmailToTaskService::address($this->editor, $this->project), 'Late spec');
        $this->assertSame([Task::TODO, null, $this->editor->id], [$late->status, $late->project_id, $late->assignee_id]);
        $this->assertNotNull($late->my_position);

        $rows = $this->rows($this->editor);
        $this->assertSame(['email_task', false, "/my-tasks?task=$mine->id"], [$rows['Quote Q4']['type'], $rows['Quote Q4']['read'], $rows['Quote Q4']['url']]);
        $this->assertSame('Email from An <an@uit.edu.vn> became a task in My tasks · 1 attachment skipped (wrong type or too large)', $rows['Quote Q4']['text']);
        $this->assertSame('email_project', $rows['Spec']['type']);
        $this->assertStringEndsWith('became a task in Demo', $rows['Spec']['text']);
        $this->assertSame(['email_issue', "/my-tasks?task=$late->id"], [$rows['Late spec']['type'], $rows['Late spec']['url']]);
        $this->assertStringEndsWith('your address for Demo can no longer add tasks, so it went to My tasks', $rows['Late spec']['text']);
        $this->assertSame(0, InboxNotification::where('type', 'assigned')->count()); // tự gửi cho mình: không có dòng assigned
        $this->getJson('/inbox/peek')->assertJson(['count' => 3, 'last' => ['title' => 'Late spec']]);
    }

    /** BR03: việc được giao là một dòng thường, lưu trữ được, Archive all lưu trữ cả nó; giao lại thì dòng cũ lên đầu, chưa đọc. */
    public function test_an_assigned_task_is_a_plain_row(): void
    {
        $task = Task::create(['creator_id' => $this->owner->id, 'title' => 'Fix form', 'project_id' => $this->project->id, 'status' => Task::TODO]);
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertOk();

        $row = $this->rows($this->editor)['Fix form'];
        $this->assertSame(['assigned', "{$this->owner->name} assigned you this task in Demo", "/projects/{$this->project->id}?task=$task->id"], [$row['type'], $row['text'], $row['url']]);
        $this->assertArrayNotHasKey('action', $row);
        $this->postJson('/inbox/notifications/archive')->assertOk();
        $n = InboxNotification::find($row['id']);
        $this->assertNotNull($n->archived_at);
        $this->assertNotNull($n->read_at); // lưu trữ là đã đọc
        $this->patchJson("/inbox/notifications/{$row['id']}", ['archived' => false, 'bookmarked' => true])->assertOk();
        $this->assertNotNull($n->fresh()->bookmarked_at);

        // Giao lại: cùng một dòng lên đầu, chưa đọc, ra khỏi Archive
        $this->patchJson("/inbox/notifications/{$row['id']}", ['archived' => true])->assertOk();
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertJson(['status' => 'todo']);
        $n->refresh();
        $this->assertSame([null, null], [$n->archived_at, $n->read_at]);
        $this->assertSame(1, InboxNotification::where('task_id', $task->id)->count());
    }

    /** Bình luận báo người phụ trách, người tạo, người đã bình luận; người được nhắc nhận @mention; tác giả không tự nhận. */
    public function test_comments_and_mentions(): void
    {
        $third = User::factory()->create();
        $this->project->members()->create(['user_id' => $third->id, 'role' => ProjectMember::EDITOR]);
        $task = Task::create(['creator_id' => $this->owner->id, 'title' => 'Login', 'project_id' => $this->project->id, 'status' => Task::TODO]);

        $this->actingAs($this->editor)->postJson("/tasks/$task->id/comments", ['body' => 'Looks good @third', 'mentions' => [$third->id]])->assertCreated();

        $this->assertSame(['comment', "{$this->editor->name} commented", 'Looks good @third'],
            collect($this->rows($this->owner)['Login'])->only('type', 'text', 'excerpt')->values()->all());
        $mention = $this->rows($third)['Login'];
        $this->assertSame(['mention', "{$this->editor->name} mentioned you"], [$mention['type'], $mention['text']]);
        $this->assertSame([], $this->rows($this->editor));
    }

    /** Hết chặn: người phụ trách việc đang chờ nhận dòng trong Inbox dù đã tắt email. */
    public function test_unblocked_task_leaves_a_row_even_with_the_email_off(): void
    {
        $this->editor->update(['notify_unblocked' => false]);
        $blocker = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'API', 'project_id' => $this->project->id, 'status' => Task::TODO]);
        $waiting = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Docs', 'project_id' => $this->project->id, 'status' => Task::TODO]);
        $this->actingAs($this->editor)->postJson("/tasks/$waiting->id/dependencies", ['blocked_by_id' => $blocker->id])->assertSuccessful();

        $this->actingAs($this->owner)->patchJson("/tasks/$blocker->id/status", ['action' => 'complete'])->assertOk();

        $this->assertSame("{$this->owner->name} completed “API”. You can start this task", $this->rows($this->editor)['Docs']['text']);
    }

    /** Chỉ chủ dòng sửa được; Mark all as read; peek đếm dòng chưa đọc chưa lưu trữ; việc vào Trash thì dòng ẩn. */
    public function test_marking_rows(): void
    {
        $a = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'A', 'status' => Task::TODO]);
        $b = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'B', 'status' => Task::TODO]);
        InboxNotification::send($this->editor->id, 'assigned', $a, $this->owner->id);
        InboxNotification::send($this->editor->id, 'assigned', $b, $this->owner->id);
        $id = InboxNotification::where('task_id', $a->id)->value('id');

        $this->actingAs($this->owner)->patchJson("/inbox/notifications/$id", ['read' => true])->assertNotFound();
        $this->actingAs($this->editor)->getJson('/inbox/peek')->assertJson(['count' => 2]);
        $this->patchJson("/inbox/notifications/$id", ['read' => true])->assertOk();
        $this->getJson('/inbox/peek')->assertJson(['count' => 1]);
        $this->postJson('/inbox/notifications/read')->assertOk();
        $this->getJson('/inbox/peek')->assertJson(['count' => 0, 'last' => null]);

        $this->deleteJson("/tasks/$a->id")->assertOk();
        $this->assertSame(['B'], array_keys($this->rows($this->editor)));
        // 2026-11-19: dòng gộp của nguồn lịch (không gắn việc) hiện tên nguồn, số việc, vài tên việc và mở My tasks
        InboxNotification::send($this->editor->id, 'calendar_batch', null, null, ['source' => 'UIT', 'count' => 7, 'titles' => ['Quiz 1', 'Lab 2'], 'url' => '/my-tasks']);
        $row = $this->rows($this->editor)['UIT'];
        $this->assertSame(['7 new tasks from UIT in My tasks', ['Quiz 1', 'Lab 2'], 5, '/my-tasks'], [$row['text'], $row['items'], $row['more'], $row['url']]);
    }
}
