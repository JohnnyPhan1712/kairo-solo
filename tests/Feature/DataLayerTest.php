<?php

namespace Tests\Feature;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Dữ liệu mặc định (UC01, UC15) và ràng buộc CSDL theo ERD. */
class DataLayerTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_gets_default_data(): void
    {
        $user = User::factory()->create();

        $this->assertSame(['Recently assigned'], array_column($user->fields()->sole()->options, 'name'));
        $this->assertSame(['list', 'board', 'calendar', 'dashboard', 'documents'], $user->views()->orderBy('position')->pluck('type')->all());
        $this->assertSame([1, 2, 3, 4, 5], $user->workingHours()->orderBy('weekday')->pluck('weekday')->all());
        $this->assertSame(40, strlen($user->inbox_token));
        $this->assertNotSame($user->inbox_token, $user->calendar_token);
    }

    public function test_course_template_creates_owner_sections_tabs_and_milestones(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Demo', 'course');

        $this->assertSame(ProjectMember::OWNER, $project->members()->sole()->role);
        $section = $project->fields()->where('system_key', 'section')->sole();
        $this->assertSame(['To do', 'In progress', 'Review', 'Done'], array_column($section->options, 'name'));
        $this->assertSame(1, $project->fields()->where('system_key', 'points')->count());
        $this->assertSame(7, $project->views()->count());
        $this->assertSame(4, $project->tasks()->where('is_milestone', true)->whereNull('due_at')->count());
    }

    public function test_database_rejects_invalid_rows(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Demo');
        $task = Task::create(['creator_id' => $owner->id, 'title' => 'A', 'status' => Task::TODO]);

        $rejects = [
            'BR12 hai chủ' => fn () => $project->members()->create(['user_id' => User::factory()->create()->id, 'role' => 'owner']),
            'bình luận không có chủ' => fn () => DB::table('comments')->insert(['author_id' => $owner->id, 'body' => 'x']),
            'BR06 ngày bắt đầu khi chưa có hạn' => fn () => $task->update(['start_date' => '2026-11-01']),
            'BR06 ngày bắt đầu sau hạn' => fn () => $task->update(['start_date' => '2026-11-05', 'due_at' => '2026-11-01 10:00']),
            'BR07 mốc có ngày bắt đầu' => fn () => $task->update(['is_milestone' => true, 'start_date' => '2026-11-01', 'due_at' => '2026-11-02 10:00']),
            'BR08 tự chờ chính mình' => fn () => $task->blockedBy()->attach($task->id),
            'khối giờ kết thúc trước bắt đầu' => fn () => $owner->timeBlocks()->create(['task_id' => $task->id, 'start_at' => '2026-11-01 10:00', 'end_at' => '2026-11-01 09:00']),
            'field thuộc cả hai chủ' => fn () => DB::table('fields')->insert(['user_id' => $owner->id, 'project_id' => $project->id, 'name' => 'x', 'type' => 'text', 'position' => 9]),
        ];

        foreach ($rejects as $case => $insert) {
            try {
                DB::transaction($insert);
                $this->fail("CSDL không chặn: {$case}");
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
