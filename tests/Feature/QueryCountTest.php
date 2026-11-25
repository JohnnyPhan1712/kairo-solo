<?php

namespace Tests\Feature;

use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Rà soát 2026-11-17, P1 + P2: số truy vấn của một trang không được tăng theo số việc. */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private int $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->me = User::factory()->create();
        $other = User::factory()->create();
        $project = app(ProjectService::class)->create($other, 'Team');
        $project->members()->create(['user_id' => $this->me->id, 'role' => ProjectMember::EDITOR]);
        $this->project = $project->id;
        // Thanh Now: ba việc có khối giờ sắp tới, cố định ở mọi cỡ dữ liệu
        foreach ([1, 2, 3] as $h) {
            $this->me->timeBlocks()->create(['task_id' => $this->task(['project_id' => $h === 1 ? $this->project : null])->id,
                'start_at' => now()->addDays($h), 'end_at' => now()->addDays($h)->addHour()]);
        }
    }

    private function task(array $a = []): Task
    {
        return Task::create($a + ['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'x', 'status' => Task::TODO]);
    }

    /** Thêm $n việc: việc cá nhân, việc dự án (có việc con, có giá trị field), và dòng thông báo Inbox của tôi. */
    private function seedTasks(int $n): void
    {
        $section = DB::table('fields')->where('project_id', $this->project)->value('id');
        for ($i = 0; $i < $n; $i++) {
            $t = $this->task($i % 2 ? ['project_id' => $this->project, 'field_values' => [$section => 'x']] : []);
            $i % 4 || $this->task(['parent_id' => $t->id, 'project_id' => $t->project_id]);
            $i % 4 || InboxNotification::create(['user_id' => $this->me->id, 'type' => 'comment', 'task_id' => $t->id, 'actor_id' => $this->me->id]);
        }
    }

    private function queries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->actingAs($this->me)->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }

    #[DataProvider('pages')]
    public function test_query_count_does_not_grow_with_tasks(string $url, int $max): void
    {
        $this->seedTasks(8);
        $this->queries($url); // lần mở đầu trong ngày có truy vấn chạy một lần (popup bắt đầu ngày, tab mặc định)
        $few = $this->queries($url);
        $this->seedTasks(200);
        $many = $this->queries($url);

        fwrite(STDERR, "NUM $few $many
");
        $this->assertSame($few, $many, "$url: $few truy vấn với 8 việc, $many với 208 việc");
        $this->assertLessThanOrEqual($max, $many);
    }

    public static function pages(): array
    {
        return ['inbox' => ['/inbox', 45], 'my tasks' => ['/my-tasks', 45]];
    }

    /** P3: mục xóa kèm dự án (việc, việc con, bình luận) không tốn truy vấn riêng ở trang Trash. */
    public function test_trash_query_count_does_not_grow_with_items_deleted_with_a_project(): void
    {
        $this->actingAs($this->me);
        $audit = app(AuditService::class);
        $project = app(ProjectService::class)->create($this->me, 'Mine');
        $add = function (int $n) use ($project) {
            for ($i = 0; $i < $n; $i++) {
                $t = $this->task(['project_id' => $project->id]);
                $i % 4 || $this->task(['parent_id' => $t->id, 'project_id' => $project->id]);
                $i % 4 || $t->comments()->create(['author_id' => $this->me->id, 'body' => 'c']);
            }
        };

        $add(4);
        $audit->batch(fn () => $project->delete());
        $this->queries('/trash'); // lần mở đầu trong ngày
        $few = $this->queries('/trash');
        $this->getJson('/trash')->assertJsonCount(1)->assertJsonPath('0.type', 'project');

        $audit->restoreFromTrash('project', $project->id, $this->me);
        $add(96);
        $audit->batch(fn () => $project->fresh()->delete());
        $many = $this->queries('/trash');
        $this->getJson('/trash')->assertJsonCount(1)->assertJsonPath('0.type', 'project');

        fwrite(STDERR, "NUM $few $many
");
        $this->assertSame($few, $many, "/trash: $few truy vấn với 4 việc, $many với 100 việc");
    }

    /**
     * P1 phần còn lại (2026-11-19): trang không nhúng nội dung page (tải khi mở, GET /pages/{id}) và chỉ nhúng một trang việc đã
     * xong (trang sau qua GET /tasks/done). Đo: 200 việc đã xong, 5 page mỗi page khoảng 40 KB chữ.
     */
    public function test_my_tasks_html_carries_no_page_text_and_one_page_of_done_tasks(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $this->task(['status' => Task::DONE, 'completed_at' => now()->subMinutes($i), 'title' => "Done $i"]);
        }
        $text = str_repeat('Bodytext ', 4500);
        for ($i = 0; $i < 5; $i++) {
            $this->me->pages()->create(['creator_id' => $this->me->id, 'title' => "Notes $i", 'position' => $i, 'content_text' => $text,
                'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]]]);
        }
        $this->queries('/my-tasks'); // lần mở đầu trong ngày
        $html = $this->actingAs($this->me)->get('/my-tasks')->assertOk()->getContent();
        // Đo 2026-11-19, trước: 37 truy vấn, HTML 1680 KB (state khoảng 610 KB), 200 việc đã xong; sau: 38 truy vấn, 1109 KB (state 71 KB), 50 việc
        preg_match('/window\.taskState = (.*)/', $html, $state);
        $this->assertLessThan(150 * 1024, strlen($state[1] ?? ''));

        $this->assertLessThan(5 * 1000, substr_count($html, 'Bodytext')); // chỉ đoạn trích ngắn của mỗi page
        $this->assertSame(MyTasksService::DONE_PAGE, substr_count($html, '0022Done ')); // tiêu đề trong JSON của state
        // trang sau: tiếp từ việc cuối, tới hết
        [, $next] = app(MyTasksService::class)->donePage($this->me, null); // con trỏ state gửi kèm (doneNext)
        $more = $this->getJson('/tasks/done?before='.urlencode(json_encode($next)))->assertOk();
        $this->assertCount(MyTasksService::DONE_PAGE, $more->json('tasks'));
        $this->assertTrue($more->json('more'));
        $this->getJson('/tasks/done?before='.urlencode('{"at":"x","id":"1"}'))->assertStatus(422);
        $outside = app(ProjectService::class)->create(User::factory()->create(), 'Not mine');
        $this->getJson("/tasks/done?project=$outside->id")->assertForbidden();
        $this->getJson("/tasks/done?project=$this->project")->assertOk()->assertJson(['tasks' => [], 'more' => false]);
        $this->assertStringStartsWith('Done '.MyTasksService::DONE_PAGE, $more->json('tasks.0.title') ?? '');
    }
}
