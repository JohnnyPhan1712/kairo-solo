<?php

namespace Tests\Feature\Meetings;

use App\Models\InboxNotification;
use App\Models\Meeting;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\MeetingAiService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 2: Gemini viết biên bản, gợi ý việc; lỗi thành failed + Try again. */
class MeetingAiTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'gemini-test']);
        Http::preventStrayRequests();
        Sleep::fake();
        $this->owner = User::factory()->create(['name' => 'Lan Nguyen', 'timezone' => 'Asia/Ho_Chi_Minh']);
        $this->editor = User::factory()->create(['name' => 'Quan Tran']);
        $this->viewer = User::factory()->create(['name' => 'Phat Le']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Group project');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function meeting(array $attrs = []): Meeting
    {
        return Meeting::create($attrs + [
            'user_id' => $this->owner->id, 'project_id' => $this->project->id, 'source' => 'meet', 'title' => 'Sprint planning',
            'status' => 'processing', 'started_at' => '2026-11-26 02:00:00',
            'transcript' => [['s' => 'Lan Nguyen', 't' => 5, 'x' => 'Quan, please finish the ERD by Friday.'], ['s' => 'Quan Tran', 't' => 70, 'x' => 'OK.']],
        ]);
    }

    private function gemini(array $out): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($out)]]], 'finishReason' => 'STOP']]];
    }

    private function answer(): array
    {
        return $this->gemini([
            'summary' => "We planned the sprint.\n\nQuan owns the ERD.",
            'decisions' => ['ERD due Friday', ''],
            'open_questions' => ['Mobile layout?'],
            'suggestions' => [
                ['title' => 'Finish the ERD', 'assignee' => 'quan tran', 'due' => '2026-11-27'],
                ['title' => 'Ask about mobile', 'assignee' => 'Phat Le', 'due' => 'Friday'], // Viewer: không gán được; hạn sai dạng
                ['title' => '  ', 'assignee' => '', 'due' => ''], // bỏ
            ],
        ]);
    }

    public function test_writes_minutes_page_and_clean_suggestions(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->answer())]);
        $m = $this->meeting();

        app(MeetingAiService::class)->write($m);

        $m->refresh();
        $this->assertSame('ready', $m->status);
        $page = Page::find($m->page_id);
        $this->assertSame($this->project->id, $page->project_id);
        $this->assertSame(['paragraph', 'paragraph', 'heading', 'bulletList', 'heading', 'bulletList'], array_column($page->content['content'], 'type'));
        $this->assertStringContainsString('ERD due Friday', $page->content_text);

        $this->assertCount(2, $m->suggestions);
        $this->assertSame(['Finish the ERD', $this->editor->id, '2026-11-27'], [$m->suggestions[0]['title'], $m->suggestions[0]['assignee'], $m->suggestions[0]['due']]);
        $this->assertSame([null, ''], [$m->suggestions[1]['assignee'], $m->suggestions[1]['due']]);

        $this->assertDatabaseHas('inbox_notifications', ['user_id' => $this->owner->id, 'type' => 'meeting']);
        Http::assertSent(fn (Request $r) => $r->hasHeader('x-goog-api-key', 'test-key') && str_contains($r->url(), 'gemini-test:generateContent')
            && str_contains($r['contents'][0]['parts'][0]['text'], 'People who can be assigned: Lan Nguyen, Quan Tran')
            && str_contains($r['contents'][0]['parts'][0]['text'], '[01:10] Quan Tran: OK.'));
    }

    public function test_prompt_names_attendees_by_their_kairo_name_never_by_email(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->answer())]);
        $this->editor->update(['email' => 'quan.t@example.com']);
        $event = $this->owner->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1'])->events()->create([
            'uid' => 'a', 'title' => 'Sprint planning', 'start_at' => now()->subHour(), 'end_at' => now(), 'attendee_emails' => 'quan.t@example.com,guest@other.org']);
        // Meet chỉ cho tên Google (khác tên Kairo) hoặc email; lịch có email nên Gemini thấy "Quan Tran" để gán việc
        $m = $this->meeting(['calendar_event_id' => $event->id, 'attendees' => ['quan.t@example.com', 'guest@other.org']]);

        app(MeetingAiService::class)->write($m);

        Http::assertSent(fn (Request $r) => str_contains($r['contents'][0]['parts'][0]['text'], 'Attendees: Quan Tran, guest')
            && ! str_contains($r['contents'][0]['parts'][0]['text'], '@'));
    }

    public function test_retries_busy_model_then_succeeds(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()->push(['error' => ['message' => 'high demand']], 503)->push($this->answer())]);
        $m = $this->meeting();

        app(MeetingAiService::class)->write($m);

        $this->assertSame('ready', $m->fresh()->status);
        Http::assertSentCount(2);
    }

    public function test_errors_become_failed_with_a_reason(): void
    {
        $m = $this->meeting();
        Http::fake(['generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['error' => ['message' => 'API key not valid']], 400)
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'not json']]], 'finishReason' => 'MAX_TOKENS']]])]);
        app(MeetingAiService::class)->write($m);
        $this->assertSame('failed', $m->fresh()->status);
        $this->assertStringContainsString('API key not valid', $m->fresh()->error);

        $m2 = $this->meeting(['title' => 'Bad JSON']);
        app(MeetingAiService::class)->write($m2);
        $this->assertSame('failed', $m2->fresh()->status);
        $this->assertStringContainsString('MAX_TOKENS', $m2->fresh()->error);

        config(['services.gemini.key' => null]);
        $m3 = $this->meeting(['title' => 'No key']);
        app(MeetingAiService::class)->write($m3);
        $this->assertStringContainsString('GEMINI_API_KEY', $m3->fresh()->error);

        $this->assertSame(3, InboxNotification::where('type', 'meeting')->where('data->failed', true)->count());
    }

    public function test_regenerate_rewrites_the_same_page_and_needs_edit_rights(): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response($this->answer())]);
        $m = $this->meeting(['status' => 'failed', 'error' => 'boom']);

        $this->actingAs($this->viewer)->postJson("/meetings/{$m->id}/regenerate")->assertForbidden();
        $this->actingAs($this->editor)->postJson("/meetings/{$m->id}/regenerate")->assertOk();
        $pageId = $m->fresh()->page_id;
        $this->assertSame('ready', $m->fresh()->status);

        $this->actingAs($this->editor)->postJson("/meetings/{$m->id}/regenerate")->assertOk();
        $this->assertSame($pageId, $m->fresh()->page_id);

        $this->actingAs($this->editor)->getJson("/meetings/{$m->id}")->assertOk()->assertJsonPath('meeting.status', 'ready');
        $this->actingAs($this->owner)->get('/inbox')->assertOk()->assertSee('Your meeting minutes are ready');
    }

    public function test_regenerate_needs_a_transcript(): void
    {
        $m = $this->meeting(['transcript' => null, 'status' => 'failed']);

        $this->actingAs($this->owner)->postJson("/meetings/{$m->id}/regenerate")->assertUnprocessable();
    }
}
