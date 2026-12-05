<?php

namespace Tests\Feature;

use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\MembershipService;
use App\Services\ProjectService;
use App\Support\Html;
use App\Support\TaskDates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** BR04.05: trang kết quả tìm kiếm như Asana, khớp mô tả, bình luận, message, page; không lộ thứ mình không mở được. */
class SearchResultsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $lan;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->lan] = User::factory()->count(2)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Launch');
        $this->project->members()->create(['user_id' => $this->lan->id, 'role' => ProjectMember::EDITOR]);
        $this->actingAs($this->owner);
    }

    private function task(string $title, array $extra = [], ?Project $in = null): Task
    {
        $in ??= $this->project;

        return Task::create($extra + ['creator_id' => $this->owner->id, 'project_id' => $in->id, 'title' => $title, 'status' => 'todo', 'position' => 0]);
    }

    private function search(array $q): array
    {
        return $this->get('/search/results?'.http_build_query($q))->assertOk()->viewData('data');
    }

    private function titles(array $q): array
    {
        return array_column($this->search($q)['rows'], 'title');
    }

    public function test_tasks_match_title_description_and_comments_but_not_html_markup(): void
    {
        $this->task('Budget plan');
        $this->task('Kickoff', ['description' => '<p>Agenda: <strong>budget</strong> review</p>']);
        $this->task('Retro')->comments()->create(['author_id' => $this->lan->id, 'body' => '<p>The budget is tight</p>']);
        $this->task('Styled', ['description' => '<p><span data-latex="x">y</span> plain words</p>']);

        $this->assertSame(['Budget plan', 'Retro', 'Kickoff'], $this->titles(['q' => 'budget'])); // khớp tiêu đề trước, rồi mới nhất
        $this->assertSame([], $this->titles(['q' => 'strong']));
        $this->assertSame([], $this->titles(['q' => 'data-latex']));
        $this->assertSame(['Budget plan'], $this->titles(['q' => 'budget', 'title_only' => 1]));
        $this->assertStringEndsWith('/projects/'.$this->project->id.'?task='.Task::where('title', 'Retro')->value('id'), $this->search(['q' => 'tight'])['rows'][0]['url']);
    }

    public function test_messages_projects_and_pages_have_their_own_tabs_with_counts(): void
    {
        $this->task('Roadmap draft');
        $msg = $this->project->messages()->create(['author_id' => $this->lan->id, 'title' => 'Weekly', 'body' => '<p>roadmap moved</p>', 'last_activity_at' => now()]);
        $msg->comments()->create(['author_id' => $this->owner->id, 'body' => 'ok']);
        app(ProjectService::class)->create($this->owner, 'Roadmap 2027');
        $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Notes', 'content' => '<p>roadmap</p>', 'content_text' => 'roadmap']);

        $data = $this->search(['q' => 'roadmap']);
        $this->assertSame(['tasks' => 1, 'messages' => 1, 'projects' => 1, 'pages' => 1], $data['counts']);
        $this->assertSame("/projects/{$this->project->id}?view=messages&message={$msg->id}", $this->search(['q' => 'roadmap', 'type' => 'messages'])['rows'][0]['url']);
        $this->assertSame(['Roadmap 2027'], $this->titles(['q' => 'roadmap', 'type' => 'projects']));
        $this->assertSame(['Notes'], $this->titles(['q' => 'roadmap', 'type' => 'pages']));
    }

    public function test_nothing_leaks_from_other_projects_only_me_tasks_former_projects_or_trash(): void
    {
        $other = app(ProjectService::class)->create($this->lan, 'Secret');
        $this->task('secret task', [], $other);
        $other->messages()->create(['author_id' => $this->lan->id, 'title' => 'secret message', 'body' => 'x', 'last_activity_at' => now()]);
        $other->pages()->create(['creator_id' => $this->lan->id, 'title' => 'secret page']);
        Task::create(['creator_id' => $this->lan->id, 'assignee_id' => $this->lan->id, 'title' => 'secret only me', 'status' => 'todo', 'position' => 0]);
        Page::create(['user_id' => $this->lan->id, 'creator_id' => $this->lan->id, 'title' => 'secret personal page']);
        $mine = $this->task('Visible', ['description' => 'secret in description']);
        $gone = $this->task('secret trashed');
        $note = $mine->comments()->create(['author_id' => $this->lan->id, 'body' => 'hidden word']);
        app(AuditService::class)->batch(function () use ($gone, $note) {
            $gone->delete();
            $note->delete();
        });

        $this->assertSame(['tasks' => 1, 'messages' => 0, 'projects' => 0, 'pages' => 0], $this->search(['q' => 'secret'])['counts']);
        $this->assertSame([], $this->titles(['q' => 'hidden word']));

        // Đã rời dự án: không còn thấy gì của dự án đó
        $this->actingAs($this->lan);
        $this->assertSame(['Visible'], $this->titles(['q' => 'in description']));
        app(MembershipService::class)->remove($this->project->members()->where('user_id', $this->lan->id)->first());
        $this->assertSame([], $this->titles(['q' => 'in description']));
    }

    public function test_a_page_shared_by_a_link_on_a_visible_task_is_found(): void
    {
        $other = app(ProjectService::class)->create($this->lan, 'Design');
        $page = $other->pages()->create(['creator_id' => $this->lan->id, 'title' => 'Brand guide', 'content_text' => 'logo rules']);
        $this->assertSame([], $this->titles(['q' => 'logo', 'type' => 'pages']));
        $this->task('Use brand')->attachments()->create(['kind' => 'link', 'url' => DocumentService::pageLink($page), 'name' => 'Brand guide', 'creator_id' => $this->lan->id]);
        $this->assertSame(['Brand guide'], $this->titles(['q' => 'logo', 'type' => 'pages']));
    }

    public function test_wildcards_are_literal_and_vietnamese_matches_without_case(): void
    {
        $this->task('Giảm 50% chi phí');
        $this->task('Giảm 500 đồng');
        $this->task('file_name.txt');
        $this->task('filename.txt');
        $this->task('Họp nhóm Việt Nam');

        $this->assertSame(['Giảm 50% chi phí'], $this->titles(['q' => '50%']));
        $this->assertSame(['file_name.txt'], $this->titles(['q' => 'file_']));
        $this->assertSame(['Họp nhóm Việt Nam'], $this->titles(['q' => 'VIỆT nam']));
    }

    public function test_filters_and_sort_apply_to_tasks(): void
    {
        $today = $this->task('Ship today', ['assignee_id' => $this->lan->id]);
        TaskDates::setDates($today, $this->owner, ['due' => now('Asia/Ho_Chi_Minh')->toDateString()]);
        $today->save();
        $this->task('Ship done', ['status' => 'done', 'completed_at' => now()]);
        Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Ship mine', 'status' => 'todo', 'position' => 0]);

        $this->assertSame(['Ship today'], $this->titles(['q' => 'ship', 'assignee' => $this->lan->id]));
        $this->assertSame(['Ship done'], $this->titles(['q' => 'ship', 'status' => 'done']));
        $this->assertSame(['Ship today'], $this->titles(['q' => 'ship', 'collaborator' => $this->lan->id])); // người phụ trách tự theo dõi
        $this->assertSame(['Ship mine'], $this->titles(['q' => 'ship', 'project' => 'my']));
        $this->assertSame(['Ship today'], $this->titles(['q' => 'ship', 'due' => 'today']));
        $this->assertSame(['Ship today'], $this->titles(['q' => 'ship', 'due' => 'range', 'from' => now()->subDay()->toDateString(), 'to' => now()->addDay()->toDateString()]));
        $this->assertSame('Ship today', $this->titles(['q' => 'ship', 'sort' => 'due'])[0]);
        $this->get('/search/results?q=ship&type=goals')->assertSessionHasErrors('type');
    }

    public function test_plain_text_is_kept_for_search_and_never_sent_to_the_browser(): void
    {
        $t = $this->task('Doc', ['description' => '<p>one</p><p>two &amp; three</p>']);
        $this->assertSame("one\ntwo & three", DB::table('tasks')->where('id', $t->id)->value('description_text'));
        $this->assertArrayNotHasKey('description_text', $t->fresh()->toArray());
        $this->assertNull(Html::searchText('<p> </p>'));
    }

    public function test_message_replies_count_and_edits_refresh_the_plain_text(): void
    {
        $msg = $this->project->messages()->create(['author_id' => $this->lan->id, 'title' => 'Weekly', 'body' => '<p>old words</p>', 'last_activity_at' => now()]);
        $reply = $msg->comments()->create(['author_id' => $this->owner->id, 'body' => '<p>vendor contract</p>']);
        $this->assertSame(['Weekly'], $this->titles(['q' => 'vendor', 'type' => 'messages']));
        $this->assertSame([], $this->titles(['q' => 'vendor', 'type' => 'messages', 'title_only' => 1]));

        $msg->update(['body' => '<p>new words</p>']);
        $this->assertSame([], $this->titles(['q' => 'old words', 'type' => 'messages']));
        app(AuditService::class)->batch(fn () => $reply->delete());
        $this->assertSame([], $this->titles(['q' => 'vendor', 'type' => 'messages']));
    }

    public function test_subtasks_open_their_parent_and_more_filters_work(): void
    {
        $parent = $this->task('Parent', ['assignee_id' => $this->lan->id]);
        $this->task('Child step', ['parent_id' => $parent->id]);
        $row = $this->search(['q' => 'child'])['rows'][0];
        $this->assertSame('Parent', $row['parent']);
        $this->assertStringEndsWith("?task={$parent->id}", $row['url']);
        $this->assertSame(['Child step'], $this->titles(['q' => 'e', 'assignee' => 'none', 'status' => 'open']));
        $this->assertSame(['Parent'], $this->titles(['q' => 'e', 'assignee' => $this->lan->id, 'due' => 'range'])); // range chưa đủ ngày: chưa lọc
        $this->get('/search/results?q=e&due=range&from=2026-12-02&to=2026-12-01')->assertSessionHasErrors('to');
    }
}
