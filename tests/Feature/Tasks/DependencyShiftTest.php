<?php

namespace Tests\Feature\Tasks;

use App\Mail\NotificationMail;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Đợt 16: dời theo phụ thuộc như Asana (Maintain buffer, Consume buffer, None; ngày lịch) và email khi hết bị chặn. */
class DependencyShiftTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $editor;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create(['timezone' => 'UTC'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->actingAs($this->owner);
    }

    private function task(string $title, string $due, ?string $start = null): Task
    {
        $id = $this->postJson('/tasks', ['title' => $title, 'project_id' => $this->project->id])->json('id');
        $this->patchJson("/tasks/$id", ['due' => $due, 'start_date' => $start])->assertOk();

        return Task::find($id);
    }

    private function dates(Task $t): array
    {
        $j = $this->getJson("/tasks/{$t->id}")->json();

        return [$j['start'], $j['due']];
    }

    /** a ← b ← c: b chờ a, c chờ b. */
    private function chain(): array
    {
        $a = $this->task('A', '2030-03-12', '2030-03-10');
        $b = $this->task('B', '2030-03-16', '2030-03-14');
        $c = $this->task('C', '2030-03-20T09:30', '2030-03-18');
        $this->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $a->id])->assertCreated();
        $this->postJson("/tasks/{$c->id}/dependencies", ['blocked_by_id' => $b->id])->assertCreated();

        return [$a, $b, $c];
    }

    private function mode(string $mode): void
    {
        $this->patchJson("/projects/{$this->project->id}", ['dependency_shift' => $mode])->assertOk()->assertJsonPath('dependency_shift', $mode);
    }

    /** Đợt 25: Work days = business thì đếm và dời theo T2–T6 (2030-03-15 là thứ Sáu). */
    public function test_business_days_skip_the_weekend_for_maintain_and_consume(): void
    {
        $this->patchJson("/projects/{$this->project->id}", ['work_days' => 'business'])->assertOk()->assertJsonPath('work_days', 'business');
        $a = $this->task('A', '2030-03-13');
        $b = $this->task('B', '2030-03-15', '2030-03-14');
        $this->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $a->id])->assertCreated();

        $this->mode('maintain');
        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-14'])->assertOk(); // +1 ngày làm việc
        $this->assertSame(['2030-03-15', '2030-03-18'], $this->dates($b)); // hạn sang thứ Hai, không phải thứ Bảy

        $this->mode('consume');
        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-15'])->assertOk(); // chồng lên ngày bắt đầu của B
        $this->assertSame(['2030-03-18', '2030-03-19'], $this->dates($b)); // bắt đầu ngày làm việc kế tiếp, giữ độ dài
    }

    public function test_none_is_the_default_and_moves_nothing(): void
    {
        [$a, $b] = $this->chain();
        $this->assertSame('none', $this->project->fresh()->dependency_shift);
        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-15'])->assertOk()->assertJsonPath('shifted', []);
        $this->assertSame(['2030-03-14', '2030-03-16'], $this->dates($b));
    }

    public function test_maintain_moves_the_whole_chain_by_the_same_days_both_ways(): void
    {
        [$a, $b, $c] = $this->chain();
        $this->mode('maintain');

        $res = $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-15'])->assertOk(); // +3 ngày lịch
        $this->assertEqualsCanonicalizing([$b->id, $c->id], collect($res->json('shifted'))->pluck('task.id')->all());
        $this->assertSame(['start_date' => '2030-03-14', 'due' => '2030-03-16'], collect($res->json('shifted'))->firstWhere('task.id', $b->id)['before']);
        $this->assertSame(['2030-03-17', '2030-03-19'], $this->dates($b));
        $this->assertSame(['2030-03-21', '2030-03-23T09:30'], $this->dates($c)); // giữ giờ hạn

        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-13'])->assertOk(); // −2
        $this->assertSame(['2030-03-15', '2030-03-17'], $this->dates($b));

        // Việc đã xong không dời; chỉ việc phía sau (A không dời khi B dời)
        $this->patchJson("/tasks/{$c->id}/status", ['action' => 'complete'])->assertOk();
        $this->patchJson("/tasks/{$b->id}", ['due' => '2030-03-20'])->assertOk()->assertJsonPath('shifted', []);
        $this->assertSame(['2030-03-10', '2030-03-13'], $this->dates($a));
    }

    public function test_consume_moves_only_when_the_change_makes_a_clash(): void
    {
        [$a, $b] = $this->chain();
        $this->mode('consume');

        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-13'])->assertOk()->assertJsonPath('shifted', []); // còn khoảng trống
        $this->assertSame(['2030-03-14', '2030-03-16'], $this->dates($b));

        $this->patchJson("/tasks/{$a->id}", ['due' => '2030-03-15'])->assertOk(); // B bắt đầu 14 ≤ 15: sang 16, giữ độ dài
        $this->assertSame(['2030-03-16', '2030-03-18'], $this->dates($b));
    }

    public function test_group_drag_does_not_shift_its_own_tasks_and_undo_can_skip_shifting(): void
    {
        [$a, $b, $c] = $this->chain();
        $this->mode('maintain');

        // Kéo A và B cùng +1: B theo ngày được kéo, chỉ C (ngoài nhóm) dời theo
        $res = $this->patchJson('/tasks/dates', ['tasks' => [
            ['id' => $a->id, 'start_date' => '2030-03-11', 'due' => '2030-03-13'],
            ['id' => $b->id, 'start_date' => '2030-03-15', 'due' => '2030-03-17'],
        ]])->assertOk();
        $this->assertSame([$c->id], collect($res->json('shifted'))->pluck('task.id')->all());
        $this->assertSame(['2030-03-19', '2030-03-21T09:30'], $this->dates($c));

        // Undo: shift=false đặt lại ngày cũ, không dời ai
        $this->patchJson('/tasks/dates', ['shift' => false, 'tasks' => [['id' => $a->id, 'start_date' => '2030-03-10', 'due' => '2030-03-12']]])
            ->assertOk()->assertJsonPath('shifted', []);
        $this->assertSame(['2030-03-15', '2030-03-17'], $this->dates($b));
    }

    public function test_only_the_owner_sets_the_mode(): void
    {
        $this->actingAs($this->editor)->patchJson("/projects/{$this->project->id}", ['dependency_shift' => 'maintain'])->assertForbidden();
        $this->actingAs($this->owner)->patchJson("/projects/{$this->project->id}", ['dependency_shift' => 'sideways'])->assertUnprocessable();
    }

    public function test_finishing_the_last_blocker_emails_the_waiting_assignee_once(): void
    {
        Mail::fake();
        $a = $this->task('A', '2030-03-12');
        $x = $this->task('X', '2030-03-12');
        $b = $this->task('B', '2030-03-16');
        $this->patchJson("/tasks/{$b->id}", ['assignee_id' => $this->editor->id])->assertOk();
        $this->actingAs($this->editor)->patchJson("/tasks/{$b->id}/status", ['action' => 'accept'])->assertOk(); // BR03
        $this->actingAs($this->owner);
        $this->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $a->id])->assertCreated();
        $this->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $x->id])->assertCreated();

        $this->patchJson("/tasks/{$a->id}/status", ['action' => 'complete'])->assertOk();
        Mail::assertNothingOutgoing(); // B còn chờ X

        $this->patchJson("/tasks/{$x->id}/status", ['action' => 'complete'])->assertOk();
        Mail::assertQueued(NotificationMail::class, fn ($m) => $m->kind === 'unblocked' && $m->hasTo($this->editor->email) && str_contains($m->subjectLine, 'B'));

        // Tắt công tắc thì không gửi
        Mail::fake();
        $this->editor->update(['notify_unblocked' => false]);
        $this->patchJson("/tasks/{$x->id}/status", ['action' => 'reopen'])->assertOk();
        $this->patchJson("/tasks/{$x->id}/status", ['action' => 'complete'])->assertOk();
        Mail::assertNothingOutgoing();
    }

    /** Rà soát P4: thư "unblocked" phát sinh trong transaction hoàn thành việc, chỉ vào hàng đợi khi commit. */
    public function test_unblocked_email_is_queued_only_when_the_completion_commits(): void
    {
        config(['queue.default' => 'database']);
        $a = $this->task('A', '2030-03-12');
        $b = $this->task('B', '2030-03-16');
        $this->patchJson("/tasks/{$b->id}", ['assignee_id' => $this->editor->id])->assertOk();
        $this->actingAs($this->editor)->patchJson("/tasks/{$b->id}/status", ['action' => 'accept'])->assertOk();
        $this->actingAs($this->owner)->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $a->id])->assertCreated();

        try {
            DB::transaction(function () use ($a) {
                $this->patchJson("/tasks/{$a->id}/status", ['action' => 'complete'])->assertOk();
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException) {
        }
        $this->assertSame(0, DB::table('jobs')->count());

        $this->patchJson("/tasks/{$a->id}/status", ['action' => 'complete'])->assertOk();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertCount(0, app('mailer')->getSymfonyTransport()->messages());
    }
}
