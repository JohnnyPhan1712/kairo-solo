<?php

namespace Tests\Feature\Meetings;

use App\Jobs\ProcessMeeting;
use App\Models\Meeting;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\MeetingRecordingService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 7: tự ghi âm (bắt đầu, đoạn 30 giây có thứ tự, Ghi tiếp, giới hạn 2 giờ, Kết thúc). */
class MeetingRecordingTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Queue::fake();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
    }

    private function start(?int $event = null): Meeting
    {
        $url = $this->actingAs($this->me)->postJson('/meetings/record', ['calendar_event_id' => $event])->assertCreated()->json('url');
        $this->assertMatchesRegularExpression('#^/meetings/\d+\?record=1$#', $url);

        return Meeting::latest('id')->first();
    }

    private function chunk(Meeting $m, int $part, int $seq, string $bytes = 'abc')
    {
        return $this->actingAs($this->me)->post("/meetings/{$m->id}/chunks", [
            'part' => $part, 'seq' => $seq, 'chunk' => UploadedFile::fake()->createWithContent('chunk.webm', $bytes),
        ], ['Accept' => 'application/json']);
    }

    public function test_start_from_my_calendar_event_only(): void
    {
        $source = $this->me->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1']);
        $event = $source->events()->create(['uid' => 'e', 'title' => 'Design review', 'start_at' => now(), 'end_at' => now()->addHour(), 'attendees' => 'Lan, Quan']);

        $m = $this->start($event->id);
        $this->assertSame(['Design review', 'recording', 'recording', ['Lan', 'Quan'], [['start' => 0, 'chunks' => 0]]], [$m->title, $m->source, $m->status, $m->attendees, $m->parts]);

        $other = User::factory()->create();
        $this->actingAs($other)->postJson('/meetings/record', ['calendar_event_id' => $event->id])->assertNotFound();
        $this->actingAs($other)->get("/meetings/{$m->id}")->assertForbidden();
    }

    public function test_chunks_append_in_order_and_skip_duplicates_or_gaps(): void
    {
        $m = $this->start();

        $this->chunk($m, 0, 0, 'AA')->assertOk()->assertJson(['next' => 1]);
        $this->chunk($m, 0, 0, 'AA')->assertOk()->assertJson(['next' => 1]); // gửi lại: bỏ
        $this->chunk($m, 0, 2, 'CC')->assertOk()->assertJson(['next' => 1]); // nhảy cóc: chờ đoạn 1
        $this->chunk($m, 0, 1, 'BB')->assertOk()->assertJson(['next' => 2]);
        $this->chunk($m, 5, 0)->assertUnprocessable();

        Storage::disk('local')->assertExists("meetings/{$m->id}/part-0.webm");
        $this->assertSame('AABB', Storage::disk('local')->get("meetings/{$m->id}/part-0.webm"));
        $this->assertSame(60, MeetingRecordingService::seconds($m->fresh()));
        $this->assertNotNull($m->fresh()->last_chunk_at);
    }

    public function test_continue_recording_opens_a_new_part(): void
    {
        $m = $this->start();
        $this->chunk($m, 0, 0)->assertOk();
        $this->travel(5)->minutes();

        $this->actingAs($this->me)->postJson("/meetings/{$m->id}/parts")->assertOk()->assertJson(['part' => 1]);
        $this->chunk($m, 1, 0, 'P1')->assertOk()->assertJson(['next' => 1]);

        $parts = $m->fresh()->parts;
        $this->assertSame(1, $parts[1]['chunks']);
        $this->assertGreaterThanOrEqual(300, $parts[1]['start']);
        $this->assertSame('P1', Storage::disk('local')->get("meetings/{$m->id}/part-1.webm"));
    }

    public function test_two_hour_limit_and_only_the_recorder_may_send(): void
    {
        $m = $this->start();
        $m->update(['parts' => [['start' => 0, 'chunks' => MeetingRecordingService::MAX_SECONDS / MeetingRecordingService::CHUNK_SECONDS]]]);

        $this->chunk($m, 0, 240)->assertUnprocessable()->assertJsonPath('errors.meeting.0', 'A recording can be at most 2 hours.');
        $this->actingAs(User::factory()->create())->post("/meetings/{$m->id}/chunks", ['part' => 0, 'seq' => 0,
            'chunk' => UploadedFile::fake()->createWithContent('c.webm', 'x')], ['Accept' => 'application/json'])->assertForbidden();
    }

    public function test_finish_queues_the_minutes_or_drops_an_empty_recording(): void
    {
        $empty = $this->start();
        $this->actingAs($this->me)->postJson("/meetings/{$empty->id}/finish")->assertOk()->assertJson(['url' => '/my-tasks?view=meetings&tab=previous']);
        $this->assertModelMissing($empty);

        $m = $this->start();
        $this->chunk($m, 0, 0)->assertOk();
        $this->actingAs($this->me)->postJson("/meetings/{$m->id}/finish")->assertOk()->assertJson(['url' => "/meetings/{$m->id}"]);
        $this->assertSame('processing', $m->fresh()->status);
        Queue::assertPushed(ProcessMeeting::class, fn ($job) => $job->meeting->is($m));

        // Đã kết thúc: không nhận thêm đoạn, không kết thúc lần nữa
        $this->chunk($m, 0, 1)->assertForbidden();
        $this->actingAs($this->me)->postJson("/meetings/{$m->id}/finish")->assertForbidden();
    }

    public function test_deleting_a_meeting_deletes_its_audio(): void
    {
        $m = $this->start();
        $this->chunk($m, 0, 0)->assertOk();

        $this->actingAs($this->me)->deleteJson("/meetings/{$m->id}")->assertOk();
        Storage::disk('local')->assertMissing("meetings/{$m->id}/part-0.webm");
    }

    public function test_one_open_recording_per_person_and_size_caps(): void
    {
        $m = $this->start();
        $this->actingAs($this->me)->postJson('/meetings/record')->assertUnprocessable();

        $big = UploadedFile::fake()->create('chunk.webm', MeetingRecordingService::MAX_CHUNK_KB + 1);
        $this->actingAs($this->me)->post("/meetings/{$m->id}/chunks", ['part' => 0, 'seq' => 0, 'chunk' => $big], ['Accept' => 'application/json'])->assertUnprocessable();

        $m->update(['parts' => [['start' => 0, 'chunks' => 3, 'bytes' => MeetingRecordingService::MAX_BYTES - 2]]]);
        $this->chunk($m, 0, 3, 'abc')->assertUnprocessable()->assertJsonPath('errors.meeting.0', 'This recording is too large. Stop it to get the minutes.');
    }

    public function test_a_resent_chunk_after_a_failed_save_is_not_written_twice(): void
    {
        $m = $this->start();
        $this->chunk($m, 0, 0, 'AA')->assertOk();
        // lần lưu đoạn 1 trước đó đã ghi byte vào tệp nhưng transaction bị hủy: đếm vẫn là 1 đoạn, 2 byte
        Storage::disk('local')->append("meetings/{$m->id}/part-0.webm", 'BB', '');

        $this->chunk($m, 0, 1, 'BB')->assertOk()->assertJson(['next' => 2]);
        $this->assertSame('AABB', Storage::disk('local')->get("meetings/{$m->id}/part-0.webm"));
    }

    public function test_record_now_in_a_project_view_belongs_to_that_project(): void
    {
        $project = app(ProjectService::class)->create($this->me, 'Group project');
        $viewer = User::factory()->create();
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);

        $this->actingAs($this->me)->postJson('/meetings/record', ['project_id' => $project->id])->assertCreated();
        $m = Meeting::latest('id')->first();
        $this->assertSame($project->id, $m->project_id);
        // bản ghi rỗng bị xóa: về view Meetings của dự án
        $this->actingAs($this->me)->postJson("/meetings/{$m->id}/finish")->assertOk()->assertJson(['url' => "/projects/{$project->id}?view=meetings"]);

        $this->actingAs($viewer)->postJson('/meetings/record', ['project_id' => $project->id])->assertUnprocessable()->assertJsonValidationErrors('project_id');
        $this->actingAs(User::factory()->create())->postJson('/meetings/record', ['project_id' => $project->id])->assertForbidden();
        $project->update(['archived_at' => now()]);
        $this->actingAs($this->me)->postJson('/meetings/record', ['project_id' => $project->id])->assertUnprocessable();
    }
}
