<?php

namespace Tests\Feature\Meetings;

use App\Models\Meeting;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\DocumentService;
use App\Services\MeetingService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 1: quyền xem/sửa/xóa, view Meetings (bước 10), biên bản ẩn khỏi Documents. */
class MeetingTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private User $outsider;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer, $this->outsider] = User::factory()->count(4)->create(['timezone' => 'UTC'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Group project');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function meeting(User $by, ?Project $project = null, string $title = 'Weekly sync'): Meeting
    {
        $page = app(DocumentService::class)->createPage($project ?? $by, $by, ['title' => $title, 'icon' => 'video']);

        return Meeting::create([
            'user_id' => $by->id, 'project_id' => $project?->id, 'page_id' => $page->id, 'source' => 'meet', 'title' => $title,
            'status' => 'ready', 'started_at' => now()->subHour(), 'ended_at' => now(),
            'transcript' => [['s' => 'Lan', 't' => 3, 'x' => 'Hello']],
        ]);
    }

    public function test_private_meeting_is_only_for_its_creator(): void
    {
        $m = $this->meeting($this->editor);

        $this->actingAs($this->editor)->get("/meetings/{$m->id}")->assertOk()->assertSee('Weekly sync');
        $this->actingAs($this->owner)->get("/meetings/{$m->id}")->assertForbidden();
        $this->actingAs($this->owner)->getJson('/meetings')->assertOk()->assertJsonMissing(['title' => 'Weekly sync']);
    }

    public function test_project_meeting_is_seen_by_members_only(): void
    {
        $m = $this->meeting($this->owner, $this->project, 'Sprint review');

        foreach ([$this->editor, $this->viewer] as $u) {
            $this->actingAs($u)->getJson('/meetings')->assertOk()->assertJsonPath('meetings.0.title', 'Sprint review');
            $this->actingAs($u)->get("/meetings/{$m->id}")->assertOk();
        }
        $this->actingAs($this->outsider)->get("/meetings/{$m->id}")->assertForbidden();
        $this->actingAs($this->outsider)->getJson('/meetings')->assertJsonMissing(['title' => 'Sprint review']);
    }

    public function test_moving_to_a_project_moves_the_minutes_and_needs_edit_rights(): void
    {
        $m = $this->meeting($this->editor);

        $this->actingAs($this->editor)->patchJson("/meetings/{$m->id}", ['project_id' => $this->project->id])
            ->assertOk()->assertJsonPath('meeting.project.id', $this->project->id);
        $page = Page::find($m->page_id);
        $this->assertSame($this->project->id, $page->project_id);
        $this->assertNull($page->user_id);

        // Viewer không sửa được; người khác người tạo không đưa về cá nhân được
        $this->actingAs($this->viewer)->patchJson("/meetings/{$m->id}", ['project_id' => null])->assertForbidden();
        $this->actingAs($this->owner)->patchJson("/meetings/{$m->id}", ['project_id' => null])->assertUnprocessable();

        // Người tạo đưa về cá nhân: page về lại người tạo
        $this->actingAs($this->editor)->patchJson("/meetings/{$m->id}", ['project_id' => null])->assertOk();
        $this->assertSame($this->editor->id, $page->fresh()->user_id);
        $this->assertNull($page->fresh()->project_id);
    }

    public function test_cannot_move_into_a_project_without_edit_rights(): void
    {
        $m = $this->meeting($this->viewer);

        $this->actingAs($this->viewer)->patchJson("/meetings/{$m->id}", ['project_id' => $this->project->id])->assertUnprocessable();
        $this->assertNull($m->fresh()->project_id);
    }

    public function test_delete_by_creator_or_project_owner_keeps_minutes_in_trash(): void
    {
        $m = $this->meeting($this->editor, $this->project);

        $this->actingAs($this->viewer)->deleteJson("/meetings/{$m->id}")->assertForbidden();
        $this->actingAs($this->owner)->deleteJson("/meetings/{$m->id}")->assertOk()->assertJsonStructure(['batch']);

        $this->assertModelMissing($m);
        $this->assertSoftDeleted('pages', ['id' => $m->page_id]);

        $mine = $this->meeting($this->editor, $this->project, 'Mine');
        $this->actingAs($this->editor)->deleteJson("/meetings/{$mine->id}")->assertOk();
        $this->assertModelMissing($mine);
    }

    public function test_minutes_cannot_be_moved_or_deleted_through_page_routes(): void
    {
        $m = $this->meeting($this->owner, $this->project);

        $this->actingAs($this->editor)->postJson("/pages/{$m->page_id}/move", ['to' => 'my'])->assertUnprocessable();
        $this->actingAs($this->editor)->deleteJson("/pages/{$m->page_id}")->assertUnprocessable();
        $this->assertSame($this->project->id, Page::find($m->page_id)->project_id);
    }

    public function test_minutes_are_hidden_from_documents(): void
    {
        $this->meeting($this->owner, $this->project, 'Hidden minutes');
        app(DocumentService::class)->createPage($this->project, $this->owner, ['title' => 'Normal page']);

        $titles = collect($this->actingAs($this->owner)->getJson("/documents?project={$this->project->id}")->assertOk()->json('pages'))->pluck('title');
        $this->assertContains('Normal page', $titles);
        $this->assertNotContains('Hidden minutes', $titles);

        $this->actingAs($this->owner)->get("/projects/{$this->project->id}")->assertOk()->assertDontSee('Hidden minutes');
    }

    public function test_upcoming_lists_my_timed_calendar_events(): void
    {
        $source = $this->owner->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1']);
        $source->events()->create(['uid' => 'a', 'title' => 'Design review', 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2),
            'url' => 'https://meet.google.com/abc-defg-hij', 'conference_url' => 'https://meet.google.com/abc-defg-hij', 'is_meeting' => true]);
        // có khách mời nhưng không có link họp: là cuộc họp, link trong mô tả chỉ là "Open" (có thể là link lạ của người mời)
        $source->events()->create(['uid' => 'g', 'title' => 'Invite from a stranger', 'start_at' => now()->addHours(3), 'end_at' => now()->addHours(4),
            'description' => 'See https://evil.example/login', 'is_meeting' => true]);
        // sự kiện có giờ nhưng không có link họp, không có khách mời: không phải cuộc họp
        $source->events()->create(['uid' => 'z', 'title' => 'Lecture B3.10', 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        $source->events()->create(['uid' => 'b', 'title' => 'Old standup', 'start_at' => now()->subHours(3), 'end_at' => now()->subHours(2)]);
        $source->events()->create(['uid' => 'c', 'title' => 'Essay is due', 'start_at' => now()->addDay(), 'end_at' => now()->addDay()]);
        // nguồn kiểu Task (Moodle) đã thành việc: không phải cuộc họp
        $this->owner->calendarSources()->create(['name' => 'Moodle', 'url' => 'https://93.184.216.34/m.ics', 'color' => '2', 'kind' => 'task'])
            ->events()->create(['uid' => 'd', 'title' => 'Lab session', 'start_at' => now()->addHour(), 'end_at' => now()->addHours(3), 'is_meeting' => true]);

        $this->actingAs($this->owner)->getJson('/meetings')->assertOk()->assertJsonCount(2, 'upcoming')->assertJsonPath('upcoming.0.title', 'Design review')
            ->assertJsonPath('upcoming.0.call', true)->assertJsonPath('upcoming.1.call', false)->assertJsonPath('upcoming.1.link', 'https://evil.example/login')
            ->assertJsonPath('sources', ['Work']);
        $this->actingAs($this->editor)->getJson('/meetings')->assertJsonCount(0, 'upcoming');
        // view Meetings của dự án không có tab Upcoming
        $this->actingAs($this->owner)->getJson("/meetings?project={$this->project->id}")->assertJsonCount(0, 'upcoming');
    }

    public function test_meetings_view_of_a_project_lists_only_its_meetings(): void
    {
        $this->meeting($this->owner, $this->project, 'Sprint review');
        $this->meeting($this->owner, null, 'My own notes');
        $other = app(ProjectService::class)->create($this->owner, 'Other project');
        $this->meeting($this->owner, $other, 'Other sync');

        $this->actingAs($this->owner)->getJson("/meetings?project={$this->project->id}")->assertOk()
            ->assertJsonCount(1, 'meetings')->assertJsonPath('meetings.0.title', 'Sprint review')->assertJsonPath('canRecord', true);
        $this->actingAs($this->owner)->getJson('/meetings')->assertJsonCount(3, 'meetings')->assertJsonPath('canRecord', true);
        $this->actingAs($this->viewer)->getJson("/meetings?project={$this->project->id}")->assertOk()->assertJsonPath('canRecord', false);
        $this->actingAs($this->outsider)->getJson("/meetings?project={$this->project->id}")->assertForbidden();
    }

    public function test_meetings_page_moved_into_my_tasks_and_every_place_has_the_view(): void
    {
        $this->actingAs($this->owner)->get('/meetings')->assertRedirect('/my-tasks?view=meetings');
        $this->actingAs($this->owner)->get('/meetings?tab=previous')->assertRedirect('/my-tasks?view=meetings');
        $this->assertTrue($this->project->views()->where('type', 'meetings')->exists());
        $this->assertTrue($this->owner->views()->where('type', 'meetings')->exists());
        $this->assertArrayNotHasKey('meetings', $this->owner->navItems());
    }

    public function test_rows_have_columns_tasks_and_per_row_rights(): void
    {
        $mine = $this->meeting($this->editor, $this->project, 'Design sync');
        $mine->update(['attendees' => ['Lan', 'Quan'], 'suggestions' => [['id' => 'a', 'title' => 'Draft ERD', 'assignee' => null, 'due' => '']]]);
        Task::create(['creator_id' => $this->editor->id, 'project_id' => $this->project->id, 'title' => 'Draft ERD', 'status' => Task::TODO, 'source_ref' => "meeting:{$mine->id}"]);

        $row = fn (User $u) => collect($this->actingAs($u)->getJson("/meetings?project={$this->project->id}")->assertOk()->json('meetings'))->firstWhere('id', $mine->id);
        $r = $row($this->editor);
        $this->assertSame([['Lan', 'Quan'], 1, 1, true, true, true], [$r['participants'], $r['made'], $r['pending'], $r['canEdit'], $r['canDelete'], $r['canMakePrivate']]);
        // Chủ dự án xóa được, không làm riêng tư meeting của người khác; Viewer chỉ xem
        $this->assertSame([true, true, false], [$row($this->owner)['canEdit'], $row($this->owner)['canDelete'], $row($this->owner)['canMakePrivate']]);
        $this->assertSame([false, false, false], [$row($this->viewer)['canEdit'], $row($this->viewer)['canDelete'], $row($this->viewer)['canMakePrivate']]);
        // việc cá nhân của người khác tạo từ meeting này: không đếm
        Task::create(['creator_id' => $this->owner->id, 'title' => 'Private follow-up', 'status' => Task::TODO, 'source_ref' => "meeting:{$mine->id}"]);
        $this->assertSame(1, $row($this->editor)['made']);
        // bị hạ xuống Viewer: không còn Make private (PATCH sẽ 403)
        $this->project->members()->where('user_id', $this->editor->id)->update(['role' => ProjectMember::VIEWER]);
        $this->assertFalse($row($this->editor)['canMakePrivate']);
    }

    public function test_participants_with_a_kairo_email_on_the_calendar_event_show_their_kairo_name(): void
    {
        $this->editor->update(['name' => 'Lan Nguyen', 'email' => 'lan@example.com']);
        $this->outsider->update(['name' => 'Stranger Danger', 'email' => 'out@example.com']); // có tài khoản nhưng không chung dự án
        $event = $this->owner->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1'])->events()->create([
            'uid' => 'a', 'title' => 'Design sync', 'start_at' => now()->subHour(), 'end_at' => now(), 'attendee_emails' => 'lan@example.com,guest@other.org,out@example.com', 'organizer' => 'boss@corp.example']);
        $m = $this->meeting($this->owner, $this->project, 'Design sync');
        // Ghi âm: người dự lấy từ lịch (email khi không có tên); Meet: tên Google khác tên Kairo vẫn hiện riêng
        $m->update(['calendar_event_id' => $event->id, 'attendees' => ['LAN@example.com', 'guest@other.org', 'out@example.com', 'Quan']]);

        // khớp người cùng dự án; người lạ không lộ tên Kairo; email không ra giao diện (giữ phần trước @)
        $expected = ['Lan Nguyen', 'guest', 'out', 'Quan'];
        $row = collect($this->actingAs($this->owner)->getJson("/meetings?project={$this->project->id}")->json('meetings'))->firstWhere('id', $m->id);
        $this->assertSame($expected, $row['participants']);
        $this->assertSame($expected, $this->actingAs($this->viewer)->getJson("/meetings/{$m->id}")->json('meeting.participants'));
        $this->assertSame('boss', $this->actingAs($this->viewer)->getJson("/meetings/{$m->id}")->json('meeting.organizer')); // người tổ chức chỉ có email
        $this->assertSame($expected, app(MeetingService::class)->participants($m->fresh()->load('calendarEvent'))); // lời nhắc Gemini: theo người tạo
        // không có sự kiện lịch: chỉ có tên
        $m->update(['calendar_event_id' => null]);
        $this->assertSame(['LAN', 'guest', 'out', 'Quan'], app(MeetingService::class)->participants($m->fresh()));
    }

    public function test_add_meeting_lists_my_private_meetings_only_where_i_can_edit(): void
    {
        $this->meeting($this->editor, null, 'My notes');
        $this->meeting($this->owner, null, 'Owner notes');

        $this->actingAs($this->editor)->getJson("/meetings?project={$this->project->id}")
            ->assertJsonCount(1, 'mine')->assertJsonPath('mine.0.title', 'My notes')->assertJsonPath('choices.0.name', 'Group project');
        $this->actingAs($this->viewer)->getJson("/meetings?project={$this->project->id}")->assertJsonCount(0, 'mine')->assertJsonCount(0, 'choices');
        $this->actingAs($this->editor)->getJson('/meetings')->assertJsonCount(0, 'mine')->assertJsonPath('sources', []);
    }
}
