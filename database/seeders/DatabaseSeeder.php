<?php

namespace Database\Seeders;

use App\Models\Field;
use App\Models\InboundEmail;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Database\Seeder;

/**
 * Dữ liệu demo (giả lập): 4 tài khoản admin/owner/editor/viewer, mật khẩu "password".
 * Không dùng WithoutModelEvents vì User::created tạo dữ liệu mặc định (UC01).
 */
class DatabaseSeeder extends Seeder
{
    private const TZ = 'Asia/Ho_Chi_Minh';

    public function run(): void
    {
        $make = fn (string $name, string $email, array $extra = []) => User::factory()->create(
            ['name' => $name, 'email' => $email] + $extra
        );
        $make('Kairo Admin', 'admin@kairo.test', ['role' => 'admin']);
        $owner = $make('Lan Nguyen', 'owner@kairo.test');
        $editor = $make('Quan Tran', 'editor@kairo.test');
        $viewer = $make('Phat Le', 'viewer@kairo.test');

        // Giờ theo múi giờ người dùng, lưu UTC; không ghi giờ là hạn cả ngày (23:59:59, xem TaskService)
        $at = fn (int $days, string $time = '23:59:59') => now(self::TZ)->addDays($days)->setTimeFromTimeString($time)->utc();

        // ---------- Dự án từ mẫu "Course project" mà Lan đã tự lưu (2026-11-05: web không còn mẫu sẵn) ----------
        $course = $owner->projectTemplates()->create(['name' => 'Course project', 'content' => [
            'section_id' => '', 'points_id' => '', 'fields' => [], 'views' => [],
            'sections' => array_map(fn ($n) => Field::option($n), ['To do', 'In progress', 'Review', 'Done']),
            'milestones' => ['Topic approval', 'Midterm demo', 'Report submission', 'Final defense'],
        ]]);
        $project = app(ProjectService::class)->create($owner, 'IS207 Course project', $course);
        $project->members()->createMany([
            ['user_id' => $editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
        $project->members()->where('user_id', $owner->id)->update(['starred' => true]);

        $section = $project->fields()->where('system_key', 'section')->first();
        [$todo, $doing, $review, $done] = array_column($section->options, 'id');
        $mySection = fn (User $u) => $u->fields()->where('system_key', 'section')->first();
        $ownerSec = $mySection($owner);
        $editorSec = $mySection($editor);

        $project->tasks()->where('is_milestone', true)->orderBy('position')->take(2)->get()
            ->each(fn (Task $m, $i) => $m->update(['due_at' => $at(7 + 21 * $i, '08:00')]));

        $pos = 4;
        $projectTask = function (array $attrs, ?string $sectionId) use ($project, $owner, $section, $ownerSec, $editorSec, &$pos) {
            $values = [$section->id => $sectionId];
            if (($attrs['status'] ?? null) !== Task::INBOX && isset($attrs['assignee_id'])) {
                $mine = $attrs['assignee_id'] === $owner->id ? $ownerSec : $editorSec;
                $values[$mine->id] = $mine->options[0]['id'];
            }

            return $project->tasks()->create($attrs + [
                'creator_id' => $owner->id,
                'status' => Task::TODO,
                'position' => ++$pos,
                'field_values' => $values,
            ]);
        };

        $erd = $projectTask(['title' => 'Draw the ERD', 'assignee_id' => $owner->id, 'status' => Task::DONE,
            'completed_at' => now()->subDays(2), 'due_at' => $at(-2)], $done);
        $api = $projectTask(['title' => 'Build task API', 'assignee_id' => $editor->id,
            'description' => 'CRUD for tasks with policies and form requests.',
            'start_date' => now(self::TZ)->toDateString(), 'due_at' => $at(4, '17:00')], $doing);
        $projectTask(['title' => 'Write migration tests', 'assignee_id' => $editor->id, 'parent_id' => $api->id], $doing);
        $ui = $projectTask(['title' => 'Implement Schedule view', 'assignee_id' => $owner->id, 'due_at' => $at(1)], $todo);
        $projectTask(['title' => 'Review report chapter 2', 'assignee_id' => $owner->id, 'due_at' => $at(0, '17:00')], $review);
        // BR03: việc được giao chưa nhận (Pending)
        $projectTask(['title' => 'Prepare demo data', 'assignee_id' => $editor->id, 'status' => Task::INBOX, 'due_at' => $at(3)], $todo);
        $projectTask(['title' => 'Collect feedback from testers'], $todo);
        $ui->blockedBy()->attach($api->id);

        // Field single-select của dự án (tô màu Timeline, nhóm Board, mẫu thuộc tính)
        $effort = $project->fields()->create(['name' => 'Effort', 'type' => 'single_select', 'position' => 2,
            'options' => [Field::option('Low', '4'), Field::option('Medium', '3'), Field::option('High', '1')]]);
        $category = $project->fields()->create(['name' => 'Category', 'type' => 'single_select', 'position' => 3,
            'options' => [Field::option('Backend', '2'), Field::option('Frontend', '5'), Field::option('Report', '6')]]);
        $set = function (Task $t, array $values) {
            $t->field_values = $values + ($t->field_values ?? []);
            $t->save();
        };
        [$low, $medium, $high] = array_column($effort->options, 'id');
        [$backend, $frontend, $report] = array_column($category->options, 'id');
        $set($erd, [$effort->id => $low, $category->id => $backend]);
        $set($api, [$effort->id => $high, $category->id => $backend]);
        $set($ui, [$effort->id => $medium, $category->id => $frontend]);
        $set($project->tasks()->where('title', 'Review report chapter 2')->sole(), [$category->id => $report]);
        // Mẫu thuộc tính Lan đã lưu: dùng lại Effort ở dự án khác qua Add field > Saved fields
        $owner->fieldTemplates()->create(['name' => 'Effort', 'type' => 'single_select', 'options' => $effort->options]);

        $api->comments()->create(['author_id' => $owner->id, 'body' => "Please follow BR42 for ordering, @{$editor->name}.",
            'mentions' => [$editor->id]]);
        $project->messages()->create(['author_id' => $owner->id, 'title' => 'Kickoff',
            'body' => 'Welcome! Midterm demo is in three weeks.', 'last_activity_at' => now()]);

        // ---------- Việc cá nhân của owner ----------
        $personal = fn (array $attrs) => Task::create($attrs + [
            'creator_id' => $owner->id,
            'assignee_id' => $owner->id,
            'status' => Task::TODO,
        ]);
        $mail = $personal(['title' => 'Read chapter 5 of the textbook', 'status' => Task::INBOX, 'source' => 'email', 'source_ref' => '<demo-1@mail.example.edu>']);
        InboundEmail::create(['user_id' => $owner->id, 'message_id' => '<demo-1@mail.example.edu>', 'subject' => 'Read chapter 5 of the textbook',
            'sender' => 'dr.nguyen@example.edu', 'received_at' => now(), 'task_id' => $mail->id]);
        $quiz = $personal(['title' => 'Database quiz', 'due_at' => $at(2, '09:00'), 'my_position' => 1,
            'field_values' => [$ownerSec->id => $ownerSec->options[0]['id']]]);
        $personal(['title' => 'Pay tuition fee', 'status' => Task::DONE, 'completed_at' => now()->subDay(),
            'my_position' => 2, 'field_values' => [$ownerSec->id => $ownerSec->options[0]['id']]]);

        // ---------- Khối giờ (chỉ việc todo, BR17) ----------
        $owner->timeBlocks()->createMany([
            ['task_id' => $quiz->id, 'start_at' => $at(0, '09:00'), 'end_at' => $at(0, '10:30')],
            ['task_id' => $ui->id, 'start_at' => $at(0, '14:00'), 'end_at' => $at(0, '16:00')],
            ['task_id' => $ui->id, 'start_at' => $at(1, '08:30'), 'end_at' => $at(1, '11:00')],
        ]);

        // ---------- Nguồn lịch mẫu ----------
        $source = $owner->calendarSources()->create([
            'name' => 'UIT Courses',
            'url' => 'https://courses.example.edu/calendar/export.ics?token=demo',
            'color' => '#4E9FB0',
            'last_synced_at' => now(),
        ]);
        $source->events()->create(['uid' => 'demo-lecture-1@courses', 'title' => 'IS207 Lecture', 'start_at' => $at(1, '07:30'), 'end_at' => $at(1, '11:00'),
            'location' => 'Room B1.10', 'categories' => 'IS207.Q11']);
        // Hạn nộp kiểu Moodle: DTSTART = DTEND lúc 00:00, hai hạn trùng giờ (Phần F 2026-11-05)
        $midnight = fn (int $days) => now(self::TZ)->addDays($days)->startOfDay()->utc();
        $source->events()->create(['uid' => 'demo-sap@courses', 'title' => 'Các chứng chỉ SAP khác is due', 'start_at' => $midnight(4), 'end_at' => $midnight(4),
            'categories' => 'IS254.Q12', 'url' => 'https://courses.example.edu/mod/assign/view.php?id=77']);
        $source->events()->create(['uid' => 'demo-dataset@courses', 'title' => 'Nộp dataset (nhóm, bản cuối) is due', 'start_at' => $midnight(4), 'end_at' => $midnight(4),
            'categories' => 'IS403.Q11', 'url' => 'https://courses.example.edu/mod/assign/view.php?id=78']);
        // BR25: sự kiện từ nguồn bật "Gửi vào Inbox" thành mục Inbox gắn với sự kiện
        $source->events()->create(['uid' => 'demo-assignment-1@courses', 'title' => 'Assignment 3 due', 'start_at' => $at(5, '23:00'), 'end_at' => $at(5, '23:59'),
            'url' => 'https://courses.example.edu/mod/assign/view.php?id=42', 'categories' => 'IS207.Q11', 'description' => 'Submit the ERD and the use case list.',
            'task_id' => $personal(['title' => 'Assignment 3 due', 'status' => Task::INBOX, 'source' => 'ics', 'due_at' => $at(5, '23:00')])->id]);
    }
}
