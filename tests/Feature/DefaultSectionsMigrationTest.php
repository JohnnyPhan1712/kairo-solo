<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Migration 2026_11_29_000100: section mặc định mới cho dữ liệu cũ, không làm việc nào mất section. */
class DefaultSectionsMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function setOptions(Field $f, array $options): void
    {
        DB::table('fields')->where('id', $f->id)->update(['options' => json_encode($options)]);
    }

    public function test_old_sections_get_the_new_defaults_and_keep_their_tasks(): void
    {
        $me = User::factory()->create();
        $project = app(ProjectService::class)->create($me, 'Old');
        $mine = Field::sectionOf($me);
        $theirs = Field::sectionOf($project);
        // Dữ liệu cũ: My tasks có Later (có việc) và Junk (trống); dự án Untitled section (có việc), In progress, Review (có việc ở Trash), Empty
        $this->setOptions($mine, [['id' => 'ra', 'name' => 'Recently assigned', 'color' => null], ['id' => 'lt', 'name' => 'Later', 'color' => 2], ['id' => 'jk', 'name' => 'Junk', 'color' => null]]);
        $this->setOptions($theirs, [['id' => 'us', 'name' => 'Untitled section', 'color' => 1], ['id' => 'ip', 'name' => 'In progress', 'color' => null],
            ['id' => 'rv', 'name' => 'Review', 'color' => null], ['id' => 'em', 'name' => 'Empty', 'color' => null]]);
        $later = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'L', 'status' => Task::TODO, 'field_values' => [$mine->id => 'lt']]);
        $first = $project->tasks()->create(['creator_id' => $me->id, 'title' => 'U', 'status' => Task::TODO, 'field_values' => [$theirs->id => 'us']]);
        $review = $project->tasks()->create(['creator_id' => $me->id, 'title' => 'R', 'status' => Task::TODO, 'field_values' => [$theirs->id => 'rv']]);
        DB::table('tasks')->where('id', $review->id)->update(['deleted_at' => now()]);

        (require database_path('migrations/2026_11_29_000100_default_sections.php'))->up();

        $mineAfter = $mine->fresh()->options;
        $this->assertSame(Field::MY_SECTIONS, array_column($mineAfter, 'name'));
        $this->assertSame(['ra', 'lt'], [$mineAfter[0]['id'], $mineAfter[3]['id']]); // Later → Do later, giữ id và màu
        $this->assertSame(2, $mineAfter[3]['color']);
        $this->assertSame('lt', $later->fresh()->field_values[$mine->id]);

        $theirsAfter = $theirs->fresh()->options;
        $this->assertSame([...Field::PROJECT_SECTIONS, 'Review'], array_column($theirsAfter, 'name'));
        $this->assertSame(['us', 'ip', 'rv'], [$theirsAfter[0]['id'], $theirsAfter[1]['id'], $theirsAfter[3]['id']]);
        $this->assertSame('us', $first->fresh()->field_values[$theirs->id]);
    }
}
