<?php

namespace Tests\Feature\Calendars;

use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Nguồn lịch .ics: UC28–UC30 (BR31, BR32, NFR04, NFR05, NFR08). */
class CalendarSourceTest extends TestCase
{
    use LegacyInbox, RefreshDatabase;

    // IP công khai: không cần DNS khi chạy test
    const URL = 'https://93.184.216.34/calendar/export.ics?token=SECRET';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        Http::preventStrayRequests();
    }

    private function ics(array $events): string
    {
        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:test\r\n".implode('', $events)."END:VCALENDAR\r\n";
    }

    private function event(string $uid, string $start, string $title, string $extra = ''): string
    {
        return "BEGIN:VEVENT\r\nUID:$uid\r\nDTSTART$start\r\nSUMMARY:$title\r\n{$extra}END:VEVENT\r\n";
    }

    private function at(int $days, string $time = '100000'): string
    {
        return ':'.now()->addDays($days)->format('Ymd')."T{$time}Z";
    }

    private function calendar(): string
    {
        $weekly = now()->subDays(2)->format('Ymd').'T080000Z';
        $skip = now()->addDays(5)->format('Ymd').'T080000Z';

        return $this->ics([
            $this->event('a', $this->at(1), 'Quiz 4', "DESCRIPTION:Chapter 3\r\n"),
            $this->event('a', $this->at(1), 'Quiz 4'),                                          // trùng UID: giữ bản có mô tả
            $this->event('b', ';VALUE=DATE:'.now()->addDays(3)->format('Ymd'), 'Assignment due'), // cả ngày
            $this->event('c', ":$weekly", 'Lecture', "RRULE:FREQ=WEEKLY;COUNT=4\r\nEXDATE:$skip\r\n"),
            $this->event('d', $this->at(2), 'Cancelled lab', "STATUS:CANCELLED\r\n"),
            $this->event('e', $this->at(-3), 'Old quiz'),
            $this->event('f', $this->at(200), 'Too far'),
        ]);
    }

    /** Mặc định là nguồn calendar (rà soát N1), đồng bộ 30 phút (N2). */
    private function add(array $extra = []): CalendarSource
    {
        $this->actingAs($this->me)->postJson('/calendar-sources', $extra + ['name' => 'Moodle', 'url' => self::URL, 'color' => 2])
            ->assertCreated()->assertJsonMissingPath('url')->assertJson(['host' => '93.184.216.34']);

        return CalendarSource::sole();
    }

    public function test_adding_a_source_keeps_events_in_range_and_a_calendar_makes_no_tasks(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->assertSame(['event', 30], [$source->kind, $source->sync_minutes]);

        $this->assertSame(self::URL, $source->url);
        $this->assertStringNotContainsString('SECRET', $source->getRawOriginal('url')); // NFR05: mã hóa khi lưu
        // a, b, Lecture 3 lần (lần 2 bị EXDATE; lần 1 đã qua), e đã qua; d bị hủy, f ngoài 90 ngày
        $this->assertEqualsCanonicalizing(['Quiz 4', 'Assignment due', 'Lecture', 'Lecture', 'Lecture', 'Old quiz'], CalendarEvent::pluck('title')->all());
        $this->assertSame('Chapter 3', CalendarEvent::where('uid', 'a')->value('description'));
        $this->assertTrue(CalendarEvent::where('uid', 'b')->value('all_day'));

        // BR32 (rà soát N1): nguồn calendar chỉ là giờ bận, không tạo việc nào, kể cả sự kiện cả ngày (Assignment due)
        $this->assertSame(0, Task::count());
    }

    public function test_skip_words_leave_matching_events_and_their_inbox_items_out(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        $this->assertSame(1, Task::where('title', 'Quiz 4')->where('status', Task::INBOX)->count());

        // Đợt 15: lưu bộ lọc thì đồng bộ lại ngay; không phân biệt hoa thường, mỗi dòng một cụm, dòng trống bỏ qua
        $this->patchJson("/calendar-sources/{$source->id}", ['skip_words' => "QUIZ\n\n  lecture"])->assertOk()
            ->assertJsonPath('skip_words', "QUIZ\n\n  lecture");
        $this->assertSame(['Assignment due'], CalendarEvent::pluck('title')->all()); // "Quiz 4", "Old quiz", "Lecture" bị bỏ
        $this->assertSame(0, Task::where('title', 'Quiz 4')->count()); // mục Inbox đi theo sự kiện
        $this->assertTrue($source->fresh()->skips('Lab is due QUIZ'));
        $this->assertFalse($source->fresh()->skips('Assignment due'));
    }

    /** Rà soát N1, N2: nguồn course đưa mọi sự kiện mới từ hôm nay vào thẳng My tasks (todo, có vị trí), kể cả sự kiện có DTEND; mặc định đồng bộ 5 phút. */
    public function test_a_course_turns_every_new_event_into_a_task_in_my_tasks(): void
    {
        Http::fake(['*' => Http::response($this->ics([
            $this->event('a', $this->at(1), 'Quiz 4'),
            $this->event('lab', $this->at(2, '080000'), 'Lab', 'DTEND'.$this->at(2, '100000')."\r\n"),
            $this->event('old', $this->at(-2), 'Old quiz'),
        ]))]);
        $this->actingAs($this->me);
        $this->postJson('/calendar-sources', ['name' => 'X', 'url' => self::URL, 'kind' => 'deadline', 'sync_minutes' => 7])
            ->assertJsonValidationErrors(['kind', 'sync_minutes']);
        $this->add(['kind' => 'task']);
        $this->getJson('/calendar-sources')->assertJson([['kind' => 'task', 'sync_minutes' => 5]]);

        $tasks = Task::orderBy('title')->get();
        $this->assertSame(['Lab', 'Quiz 4'], $tasks->pluck('title')->all()); // sự kiện đã qua không thành việc
        foreach ($tasks as $task) {
            $this->assertSame([Task::TODO, $this->me->id, 'ics'], [$task->status, $task->assignee_id, $task->source]);
            $this->assertNotNull($task->my_position);
        }
        // 2026-11-19: sự kiện có độ dài thành việc có hạn lúc kết thúc, ước lượng và khối giờ đúng giờ sự kiện; hạn nộp là lúc đó
        $this->assertSame(now()->addDays(2)->format('Y-m-d').' 10:00', $tasks[0]->due_at->format('Y-m-d H:i'));
        $this->assertSame([120, 1], [$tasks[0]->estimate_minutes, $tasks[0]->timeBlocks()->count()]);
        $this->assertSame([null, 0], [$tasks[1]->estimate_minutes, $tasks[1]->timeBlocks()->count()]);
        $this->assertSame($tasks[1]->id, CalendarEvent::where('uid', 'a')->value('task_id'));
    }

    /** 2026-11-19: việc cũ tạo từ sự kiện có độ dài, chưa ai đụng, nhận hạn lúc kết thúc, ước lượng và khối giờ; việc đã sửa giữ nguyên. */
    public function test_the_migration_plans_old_tasks_of_timed_events(): void
    {
        Http::fake(['*' => Http::response($this->ics([
            $this->event('lab', $this->at(2, '080000'), 'Lab', 'DTEND'.$this->at(2, '100000')."
"),
            $this->event('moved', $this->at(3, '080000'), 'Moved', 'DTEND'.$this->at(3, '090000')."
"),
        ]))]);
        $this->add();
        $old = fn (string $uid) => tap(Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::TODO, 'title' => $uid,
            'due_at' => CalendarEvent::where('uid', $uid)->value('start_at')]), fn ($t) => CalendarEvent::where('uid', $uid)->update(['task_id' => $t->id]));
        $lab = $old('lab');
        $moved = $old('moved');
        $moved->update(['due_at' => $moved->due_at->addDay()]); // người dùng đã dời hạn: không đụng

        (require database_path('migrations/2026_11_19_000300_plan_tasks_made_from_timed_events.php'))->up();

        $lab->refresh();
        $this->assertSame(now()->addDays(2)->format('Y-m-d').' 10:00', $lab->due_at->format('Y-m-d H:i'));
        $this->assertSame([120, 1], [$lab->estimate_minutes, $lab->timeBlocks()->count()]);
        $this->assertSame([null, 0], [$moved->fresh()->estimate_minutes, $moved->timeBlocks()->count()]);
    }

    /** Rà soát N1: migration chuyển auto_task bật thành course, còn lại calendar; nguồn cũ đồng bộ 15 phút như lịch chạy trước. */
    public function test_the_migration_turns_auto_task_into_kind(): void
    {
        $migration = require database_path('migrations/2026_11_18_000000_add_kind_and_sync_minutes_to_calendar_sources.php');
        $migration->down();
        foreach (['Moodle' => true, 'Timetable' => false] as $name => $auto) {
            DB::table('calendar_sources')->insert(['user_id' => $this->me->id, 'name' => $name, 'url' => 'x', 'auto_task' => $auto, 'created_at' => now()]);
        }
        $migration->up();

        $this->assertSame(['Moodle' => 'course', 'Timetable' => 'calendar'], DB::table('calendar_sources')->orderBy('name')->pluck('kind', 'name')->all());
        $this->assertSame([15, 15], DB::table('calendar_sources')->pluck('sync_minutes')->map(fn ($m) => (int) $m)->all());
        $this->assertFalse(Schema::hasColumn('calendar_sources', 'auto_task'));
    }

    /** Rà soát N2: lịch chạy mỗi 5 phút, chỉ đồng bộ nguồn chưa đồng bộ được lần nào hoặc lần thành công cuối đã cũ hơn sync_minutes. */
    public function test_the_scheduler_only_syncs_sources_whose_turn_has_come(): void
    {
        $this->assertSame(['*/5 * * * *'], collect(app(Schedule::class)->events())
            ->filter(fn ($e) => str_contains($e->command, 'calendars:sync'))->pluck('expression')->values()->all());
        Http::fake(['*' => Http::response($this->ics([$this->event('a', $this->at(1), 'Quiz 4')]))]);
        $make = fn (string $name, int $minutes, ?int $secondsAgo) => CalendarSource::create(['user_id' => $this->me->id, 'name' => $name,
            'url' => self::URL, 'sync_minutes' => $minutes, 'last_synced_at' => $secondsAgo === null ? null : now()->subSeconds($secondsAgo)]);
        $never = $make('Never', 30, null);
        $due = $make('Due', 15, 15 * 60);
        $five = $make('Five', 5, 297); // lần trước xong trễ vài giây sau mốc chạy: vẫn tới lượt
        $early = $make('Early', 30, 10 * 60);

        $this->artisan('calendars:sync')->expectsOutput('Synced 3 of 3 calendars.')->assertSuccessful();

        foreach ([$never, $due, $five] as $source) {
            $this->assertSame(1, $source->events()->count(), $source->name);
        }
        $this->assertSame(0, $early->events()->count());
        $this->assertTrue($early->fresh()->last_synced_at->lt(now()->subMinutes(9)));
    }

    /** Đợt 26: only_words giữ sự kiện chứa cụm; skip_words loại tiếp; sự kiện bị loại đi kèm mục Inbox của nó. */
    public function test_only_words_keep_matching_events_and_drop_the_rest_with_their_inbox_items(): void
    {
        Http::fake(['*' => Http::response($this->ics([$this->event('a', $this->at(1), 'Quiz 4'), $this->event('b', $this->at(2), 'Assignment due'), $this->event('c', $this->at(3), 'Quiz extra')]))]);
        $source = $this->add();
        $this->legacyInbox();
        $this->assertSame(3, Task::count());

        $this->patchJson("/calendar-sources/{$source->id}", ['only_words' => "QUIZ

"])->assertOk()->assertJsonPath('only_words', 'QUIZ');
        $this->assertEqualsCanonicalizing(['Quiz 4', 'Quiz extra'], CalendarEvent::pluck('title')->all());
        $this->assertSame(2, Task::count());

        $this->patchJson("/calendar-sources/{$source->id}", ['skip_words' => 'extra'])->assertOk();
        $this->assertSame(['Quiz 4'], CalendarEvent::pluck('title')->all());
        $this->assertSame(['Quiz 4'], Task::pluck('title')->all());
    }

    /** Đợt 26: đã có việc đang mở trùng tên (sau trim, không phân biệt hoa thường) thì gắn vào, không tạo việc thứ hai. */
    public function test_sync_links_to_an_open_task_with_the_same_title_instead_of_making_another(): void
    {
        $mine = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::TODO, 'title' => '  quiz 4 ']);
        $done = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::DONE, 'title' => 'Assignment due']);
        Http::fake(['*' => Http::response($this->ics([$this->event('a', $this->at(1), 'Quiz 4'), $this->event('b', $this->at(2), 'Assignment due')]))]);
        $this->add(['kind' => 'task']);

        $this->assertSame($mine->id, CalendarEvent::where('uid', 'a')->value('task_id'));
        $this->assertSame(3, Task::count()); // việc đã done không được tính: Assignment due có việc mới
        $this->assertNotSame($done->id, CalendarEvent::where('uid', 'b')->value('task_id'));
    }

    /** Rà soát L1: việc dự án chờ Accept và mục Inbox từ email trùng tên sự kiện không bị gắn, không bị xóa theo lịch. */
    public function test_sync_never_links_or_deletes_tasks_that_did_not_come_from_the_calendar(): void
    {
        $owner = User::factory()->create();
        $project = app(\App\Services\ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $this->me->id, 'role' => 'editor']);
        $pending = Task::create(['creator_id' => $owner->id, 'assignee_id' => $this->me->id, 'project_id' => $project->id, 'status' => Task::PENDING, 'title' => 'Quiz 4']);
        $mail = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::INBOX, 'source' => 'email', 'title' => 'Assignment due']);
        $both = [$this->event('a', $this->at(1), 'Quiz 4'), $this->event('b', $this->at(2), 'Assignment due')];
        Http::fake(['*' => Http::sequence()->push($this->ics($both))->push($this->ics([$both[1]]))]);
        $source = $this->add(['kind' => 'task']);

        $this->assertSame(4, Task::count()); // mỗi sự kiện có việc riêng
        $this->assertNotContains($pending->id, CalendarEvent::pluck('task_id'));
        $this->assertNotContains($mail->id, CalendarEvent::pluck('task_id'));

        // dữ liệu đã gắn nhầm từ trước khi sửa: sự kiện biến mất, hoặc xóa nguồn, không kéo theo việc không phải của lịch
        Task::whereIn('id', CalendarEvent::pluck('task_id'))->forceDelete();
        CalendarEvent::where('uid', 'a')->update(['task_id' => $pending->id]);
        CalendarEvent::where('uid', 'b')->update(['task_id' => $mail->id]);
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk();
        $this->assertNotNull(Task::find($pending->id)); // fresh() thấy cả việc trong Trash nên không dùng
        $this->deleteJson("/calendar-sources/$source->id")->assertOk();
        $this->assertNotNull(Task::find($mail->id));
    }

    /** Đợt 26: Convert cũng gắn vào việc đang mở trùng tên; việc ở Inbox thì sang todo. */
    public function test_convert_links_to_an_open_task_with_the_same_title(): void
    {
        Http::fake(['*' => Http::response($this->ics([$this->event('a', $this->at(1), 'Quiz 4')]))]);
        $this->add()->update(['kind' => 'task']);
        $event = CalendarEvent::sole();
        $mine = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::INBOX, 'title' => 'QUIZ 4']);

        $this->postJson("/calendar-events/$event->id/convert")->assertOk()
            ->assertJson(['created' => false, 'task' => ['id' => $mine->id, 'status' => 'todo']]);
        $this->assertSame($mine->id, $event->fresh()->task_id);
        $this->assertSame(1, Task::count());
    }

    public function test_unsafe_or_bad_links_are_refused_and_nothing_is_saved(): void
    {
        Http::fake([
            '93.184.216.34/redirect' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
            '93.184.216.34/html*' => Http::response('<html>Login</html>'),
            '93.184.216.34/big' => Http::response('BEGIN:VCALENDAR'.str_repeat('x', 5 * 1024 * 1024 + 10)),
        ]);
        $this->actingAs($this->me);
        foreach ([
            'ftp://93.184.216.34/a.ics' => 'url',
            'http://127.0.0.1/a.ics' => 'private network',
            'http://10.0.0.5/a.ics' => 'private network',
            'https://93.184.216.34/redirect' => 'private network',     // NFR04: kể cả khi chuyển hướng
            'https://93.184.216.34/html?token=SECRET' => 'not an iCalendar',
            'https://93.184.216.34/big' => 'larger than 5 MB',
        ] as $url => $why) {
            $msg = $this->postJson('/calendar-sources', ['name' => 'X', 'url' => $url])->assertJsonValidationErrors('url')->json('errors.url.0');
            $this->assertStringContainsStringIgnoringCase($why, $msg);
            $this->assertStringNotContainsString('SECRET', $msg); // NFR05: chỉ tên máy chủ
        }
        $this->assertSame(0, CalendarSource::count());
    }

    public function test_sync_updates_by_uid_keeps_converted_tasks_and_keeps_old_events_on_error(): void
    {
        // Lần sau: a đổi tên, b biến mất, thêm g; không tạo lại việc Inbox cho a. Lần thứ ba: máy chủ lỗi
        Http::fake(['*' => Http::sequence()
            ->push($this->calendar())
            ->push($this->ics([$this->event('a', $this->at(1), 'Quiz 4 (moved)'), $this->event('g', $this->at(4), 'New lab')]))
            ->push('Service unavailable', 503)]);
        $source = $this->add();
        $this->legacyInbox();
        $quiz = CalendarEvent::where('uid', 'a')->sole();
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJson(['error' => null]);

        $this->assertSame('Quiz 4 (moved)', $quiz->fresh()->title);
        $this->assertEqualsCanonicalizing(['a', 'g'], CalendarEvent::pluck('uid')->all());
        // b biến mất: việc của b còn ở Inbox nên bị xóa mềm (hệ thống, không người dùng) (UC29 bước 7)
        $this->assertTrue(Task::onlyTrashed()->where('title', 'Assignment due')->exists());
        $this->assertNull(AuditLog::where('auditable_type', 'task')->where('action', 'deleted')->value('user_id'));
        $this->assertSame(0, Task::where('title', 'New lab')->count()); // nguồn calendar: sự kiện mới không thành việc
        $this->assertSame(1, Task::where('title', 'Quiz 4')->count());

        // Lỗi: giữ nguyên sự kiện cũ, chỉ ghi lỗi kèm tên máy chủ
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJsonPath('error', '93.184.216.34 answered with error 503. Your earlier events are kept.');
        $this->assertSame(2, CalendarEvent::count());
    }

    public function test_convert_to_task_never_makes_two_tasks_for_one_event(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $this->add()->update(['kind' => 'task']); // đổi loại chỉ áp dụng cho sự kiện mới
        $this->legacyInbox();
        $event = CalendarEvent::where('uid', 'a')->sole();

        // 3b: còn ở Inbox thì chuyển sang todo; 3a: lần sau mở việc cũ
        $id = $this->postJson("/calendar-events/$event->id/convert")->assertOk()->assertJson(['created' => false, 'task' => ['status' => 'todo']])->json('task.id');
        $this->postJson("/calendar-events/$event->id/convert")->assertOk()->assertJsonPath('task.id', $id);

        // 3c: việc cũ đã xóa thì tạo việc mới vào My tasks
        app(AuditService::class)->batch(fn () => Task::find($id)->delete());
        $this->postJson("/calendar-events/$event->id/convert")->assertCreated()->assertJson(['created' => true, 'task' => ['title' => 'Quiz 4', 'status' => 'todo']]);

        $this->actingAs(User::factory()->create())->postJson("/calendar-events/$event->id/convert")->assertNotFound();
    }

    /**
     * Rà soát N1: nguồn Event không tạo việc nào (kể cả hạn, cả ngày); 2026-11-19: cũng không Convert được. Nguồn Task Convert mọi
     * sự kiện: có độ dài thì ước lượng = độ dài, khối giờ đúng giờ sự kiện, hạn lúc kết thúc (BR25); cả ngày thì hạn cả ngày.
     */
    public function test_an_event_calendar_makes_no_tasks_and_a_timed_event_converts_to_a_planned_task(): void
    {
        Http::fake(['*' => Http::response($this->ics([
            $this->event('due', $this->at(1, '235900'), 'Essay is due'),
            $this->event('day', ';VALUE=DATE:'.now()->addDays(2)->format('Ymd'), 'Holiday'),
            $this->event('lab', $this->at(2, '080000'), 'Lab', 'DTEND'.$this->at(2, '100000')."\r\n"),
            $this->event('class', $this->at(1, '130000'), 'Lecture', 'DTEND'.$this->at(1, '150000')."\r\nRRULE:FREQ=WEEKLY;COUNT=3\r\n"),
        ]))]);
        $source = $this->add();
        $this->assertSame(0, Task::count());

        $lab = CalendarEvent::where('uid', 'lab')->sole();
        $this->postJson("/calendar-events/$lab->id/convert")->assertUnprocessable()->assertJsonValidationErrors('event');
        $source->update(['kind' => 'task']);
        $res = $this->postJson("/calendar-events/$lab->id/convert")->assertCreated()->assertJson(['created' => true, 'task' => ['title' => 'Lab', 'status' => 'todo']]);
        $task = Task::sole();
        $this->assertSame(now()->addDays(2)->format('Y-m-d').' 10:00', $task->due_at->format('Y-m-d H:i')); // hạn lúc kết thúc
        $this->assertSame(120, $task->estimate_minutes);
        $this->assertNull($task->start_date); // cùng ngày với hạn (BR07)
        $block = $task->timeBlocks()->sole();
        $this->assertSame([$lab->start_at->toIso8601String(), $lab->end_at->toIso8601String()], [$block->start_at->toIso8601String(), $block->end_at->toIso8601String()]);
        $res->assertJsonPath('block.id', (string) $block->id);
        $this->assertSame($task->id, $lab->fresh()->task_id);
        $this->postJson('/calendar-events/'.CalendarEvent::where('uid', 'day')->value('id').'/convert')->assertCreated()->assertJsonPath('task.status', 'todo')
            ->assertJsonPath('block', null);
        $this->assertSame(1, \App\Models\TimeBlock::count()); // cả ngày: chỉ hạn, không khối
    }

    public function test_hiding_an_event_is_the_owners_choice_and_survives_a_sync(): void
    {
        $lab = fn () => $this->event('lab', $this->at(2, '080000'), 'Lab', 'DTEND'.$this->at(2, '100000')."\r\n");
        Http::fake(['*' => Http::sequence()->push($this->ics([$lab()]))->push($this->ics([$lab()]))]);
        $source = $this->add();
        $event = CalendarEvent::sole();
        DB::table('audit_logs')->delete();

        $this->patchJson("/calendar-events/$event->id", [])->assertJsonValidationErrors('hidden');
        $this->patchJson("/calendar-events/$event->id", ['hidden' => true])->assertOk()->assertExactJson(['id' => $event->id, 'hidden' => true]);
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJson(['error' => null, 'events' => [['title' => 'Lab', 'hidden' => true]]]);
        $this->assertNotNull($event->fresh()->hidden_at); // đồng bộ cập nhật theo UID, không bỏ ẩn
        $this->assertSame(0, AuditLog::count()); // không ghi nhật ký, như đồng bộ sự kiện

        $this->actingAs(User::factory()->create())->patchJson("/calendar-events/$event->id", ['hidden' => false])->assertNotFound();
        $this->assertNotNull($event->fresh()->hidden_at);
        $this->actingAs($this->me)->patchJson("/calendar-events/$event->id", ['hidden' => false])->assertOk()->assertJson(['hidden' => false]);
        $this->assertNull($event->fresh()->hidden_at);
    }

    public function test_only_the_owner_edits_and_deleting_goes_to_trash_with_undo(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        $this->patchJson("/calendar-sources/$source->id", ['name' => 'Timetable', 'kind' => 'task', 'sync_minutes' => 60])->assertOk()
            ->assertJson(['name' => 'Timetable', 'kind' => 'task', 'sync_minutes' => 60]);

        $this->actingAs(User::factory()->create())->patchJson("/calendar-sources/$source->id", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/calendar-sources/$source->id")->assertForbidden();

        $batch = $this->actingAs($this->me)->deleteJson("/calendar-sources/$source->id")->assertOk()->json('batch_id');
        $this->getJson('/calendar-sources')->assertJsonCount(0);
        $this->assertFalse(Task::where('title', 'Quiz 4')->exists()); // mục Inbox đi theo nguồn (UC28 1b)
        $this->postJson("/undo/$batch")->assertOk();
        $this->getJson('/calendar-sources')->assertJsonCount(1)->assertJsonPath('0.events.0.title', 'Quiz 4');
        $this->assertTrue(Task::where('title', 'Quiz 4')->where('status', Task::INBOX)->exists());
    }

    /** Inbox (JSON) của mình: tiêu đề và tên nguồn. */
    private function inbox(): array
    {
        return collect($this->getJson('/inbox')->assertOk()->json())->map(fn ($t) => $t['title'].'|'.$t['from'])->sort()->values()->all();
    }

    public function test_deleting_a_source_takes_its_inbox_items_in_the_same_batch_and_restore_brings_them_back(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        // Quiz 4 đã chuyển sang todo: giữ lại; các mục khác của nguồn còn ở Inbox
        $quiz = CalendarEvent::where('uid', 'a')->sole();
        $this->postJson("/calendar-events/$quiz->id/convert")->assertOk();
        $this->assertSame(['Assignment due|Moodle', 'Lecture|Moodle', 'Lecture|Moodle'], $this->inbox());

        $batch = $this->deleteJson("/calendar-sources/$source->id")->assertOk()->json('batch_id');
        $this->assertSame([], $this->inbox());
        $this->assertSame(0, Task::inboxOf($this->me)->count());
        $this->assertSame(3, AuditLog::where('batch_id', $batch)->where('auditable_type', 'task')->where('action', 'deleted')->count());
        $this->assertSame(Task::TODO, Task::where('title', 'Quiz 4')->sole()->status); // việc đã chuyển vẫn giữ

        // Trash chỉ hiện nguồn (mục Inbox là mục xóa kèm, BR41); một mục Inbox lẻ phải khôi phục nguồn trước
        $trash = $this->getJson('/trash')->assertOk()->json();
        $this->assertSame(['calendar_source'], array_column($trash, 'type'));
        $this->assertSame('3 tasks', $trash[0]['with']);
        $lecture = Task::onlyTrashed()->where('title', 'Lecture')->first();
        $this->postJson("/trash/task/$lecture->id/restore")->assertForbidden();

        // Undo trả đủ nguồn và mục Inbox
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame(['Assignment due|Moodle', 'Lecture|Moodle', 'Lecture|Moodle'], $this->inbox());

        // Restore ở Trash (quá hạn Undo) cũng trả đủ
        $this->deleteJson("/calendar-sources/$source->id")->assertOk();
        $this->travel(2)->minutes();
        $this->postJson("/trash/calendar_source/$source->id/restore")->assertOk();
        $this->assertSame(['Assignment due|Moodle', 'Lecture|Moodle', 'Lecture|Moodle'], $this->inbox());
    }

    public function test_sync_keeps_a_converted_task_when_its_event_disappears(): void
    {
        Http::fake(['*' => Http::sequence()->push($this->calendar())->push($this->ics([$this->event('g', $this->at(4), 'New lab')]))]);
        $source = $this->add();
        $this->legacyInbox();
        $quiz = CalendarEvent::where('uid', 'a')->sole();
        $this->postJson("/calendar-events/$quiz->id/convert")->assertOk();
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJson(['error' => null]);

        $this->assertSame(Task::TODO, Task::where('title', 'Quiz 4')->sole()->status);
        $this->assertSame([], $this->inbox()); // mục Inbox cũ của sự kiện đã mất bị dọn; New lab không thành việc
    }

    public function test_an_event_that_ages_out_of_the_sync_window_keeps_its_inbox_item(): void
    {
        Http::fake(['*' => Http::sequence()->push($this->ics([$this->event('a', $this->at(1), 'Quiz 4')]))->push($this->ics([]))]);
        $source = $this->add();
        $this->legacyInbox();
        $this->travel(9)->days(); // Quiz 4 giờ là 8 ngày trước, ngoài khoảng 7 ngày: không còn trong file nhưng không phải bị xóa ở nguồn
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJson(['error' => null]);

        $this->assertSame(0, CalendarEvent::count());
        $this->assertSame(['Quiz 4|'], $this->inbox());
    }

    public function test_orphaned_inbox_items_never_show(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        $quiz = CalendarEvent::where('uid', 'a')->sole();
        $this->postJson("/calendar-events/$quiz->id/convert")->assertOk();
        // Dữ liệu mồ côi từ trước bản sửa: nguồn xóa mềm mà mục Inbox ở lại. Mục mất sự kiện (nguồn còn) vẫn hiện, ghi "Calendar"
        $other = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Old', 'url' => self::URL]);
        $kept = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::INBOX, 'title' => 'Kept', 'source' => 'ics']);
        $other->events()->create(['uid' => 'k', 'recurrence_id' => '', 'title' => 'Kept', 'start_at' => now()->addDay(), 'all_day' => false, 'task_id' => $kept->id]);
        DB::table('calendar_sources')->where('id', $source->id)->update(['deleted_at' => now()]);
        CalendarEvent::where('uid', 'k')->delete();
        $email = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::INBOX, 'title' => 'From email', 'source' => 'email']);

        // Phòng thủ: Inbox và số đếm không hiện mục của nguồn đã xóa
        $this->assertSame(['From email|', 'Kept|'], $this->inbox());
        $this->assertSame(2, Task::inboxOf($this->me)->count());
        $this->get('/inbox')->assertOk()->assertSee('hidden ></span>Calendar · Added', false); // 21.1: không có tên nguồn thì không vẽ chấm (Đợt 12: chấm ẩn)
    }

    public function test_an_inbox_item_deleted_on_its_own_stays_apart_from_its_source(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        $quiz = Task::where('title', 'Quiz 4')->sole();
        $this->deleteJson("/tasks/$quiz->id")->assertOk();
        $this->travel(2)->minutes();
        $this->deleteJson("/calendar-sources/$source->id")->assertOk();

        // Khôi phục nguồn chỉ trả lô của nguồn; mục xóa riêng hiện lại trong Trash, khôi phục riêng được
        $this->postJson("/trash/calendar_source/$source->id/restore")->assertOk();
        $this->assertNotContains('Quiz 4|Moodle', $this->inbox());
        $this->assertSame(['task'], array_column($this->getJson('/trash')->json(), 'type'));
        $this->postJson("/trash/task/$quiz->id/restore")->assertOk();
        $this->assertContains('Quiz 4|Moodle', $this->inbox());
    }

    public function test_purging_trash_removes_a_deleted_source_with_its_inbox_items(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->legacyInbox();
        $this->deleteJson("/calendar-sources/$source->id")->assertOk();
        $this->travel(31)->days();
        $this->artisan('trash:purge')->assertSuccessful();

        $this->assertSame(0, CalendarSource::withTrashed()->count());
        $this->assertSame(0, Task::withTrashed()->where('status', Task::INBOX)->count());
        $this->assertSame(0, CalendarEvent::count());
    }
}
