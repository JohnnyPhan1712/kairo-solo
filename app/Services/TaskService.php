<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\AuditLog;
use App\Models\CalendarEvent;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Support\Html;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Module Việc và Inbox (UC04–UC10). Phụ trách: Quân.
 * Hạn: giao diện dùng '' | 'YYYY-MM-DD' | 'YYYY-MM-DDTHH:MM' theo múi giờ người dùng; lưu due_at theo UTC,
 * hạn không có giờ lưu 23:59:59 giờ địa phương (giây 59 là dấu "không có giờ").
 */
class TaskService
{
    /**
     * Đợt 9, kiểu lặp như mục Repeats của Asana: daily | weekly:<thứ,...> (0 = CN ... 6 = T7) | monthly (cùng ngày) |
     * yearly | periodic:<n> (n ngày sau khi xong).
     */
    const REPEAT_RULE = '/^(daily|monthly|yearly|weekly:[0-6](,[0-6]){0,6}|periodic:([1-9]\d{0,2}))$/';

    /** Lần kế tiếp vừa sinh khi hoàn thành việc lặp (TaskController::status trả kèm để giao diện hiện ngay). */
    public ?Task $repeated = null;

    /** Đợt 16: việc chờ vừa bị dời theo trong lần sửa này (controller trả kèm để giao diện cập nhật và hiện Undo). */
    public array $shifted = [];

    /** Việc mà thao tác này tự đặt ngày (kéo nhóm, Undo): không dời theo, không tính là bị dời. */
    private array $pinned = [];

    const SHIFTS = ['none', 'maintain', 'consume'];

    public function __construct(private AuditService $audit) {}

    // ---------- Tạo (UC04, UC07) ----------

    public function create(User $user, array $data): Task
    {
        $parent = isset($data['parent_id']) ? Task::findOrFail($data['parent_id']) : null;
        if ($parent?->parent_id) {
            $this->fail('parent_id', 'Subtasks cannot have their own subtasks.'); // BR04: một cấp
        }
        $project = ($projectId = $parent ? $parent->project_id : ($data['project_id'] ?? null)) ? Project::findOrFail($projectId) : null;

        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'] ?? null, // lọc ở Task::description (Đợt 14)
            'creator_id' => $user->id,
            'project_id' => $project?->id,
            'parent_id' => $parent?->id,
            'status' => Task::TODO, // BR01: tự thêm thì todo ngay
            'is_milestone' => (bool) ($data['is_milestone'] ?? false),
        ]);
        // Dự án: việc cấp trên chưa giao ai, việc con giao được cho thành viên; việc cá nhân: người tạo (BR04, BR09)
        $task->assignee_id = ! $project ? $user->id : ($parent ? ($data['assignee_id'] ?? null) : null);
        if ($project && $task->assignee_id) {
            $this->requireMember($project, $task->assignee_id);
            if ($task->assignee_id !== $user->id) {
                $task->status = Task::INBOX; // BR03: việc con giao cho người khác cũng chờ Accept (Đợt 5)
            }
        }
        $this->setDates($task, $user, $data);
        $this->setPlanned($task, $user, $data);
        if ($project) { // Đợt 20: việc mới mang người phụ trách, ngày của cột bị khóa
            $task->assignee_id && $this->guardColumn($project, $user, 'assignee');
            ($task->due_at || $task->start_date) && $this->guardColumn($project, $user, 'due');
        }

        return DB::transaction(function () use ($task, $user, $project, $parent, $data) {
            $values = $data['field_values'] ?? [];
            if (! $parent) {
                $section = $this->sectionField($project ?? $user); // vào section được chọn hoặc section đầu (BR09)
                $values[$section->id] ??= $section->options[0]['id'];
                $project ? $task->position = $this->nextPosition('project_id', $project->id, 'position')
                    : $task->my_position = $this->nextPosition('assignee_id', $user->id, 'my_position');
            }
            if ($parent && $task->assignee_id === $user->id) { // việc con tự nhận: vào My tasks ngay (Đợt 5)
                $section = $this->sectionField($user);
                $values[$section->id] ??= $section->options[0]['id'];
                $task->my_position = $this->nextPosition('assignee_id', $user->id, 'my_position');
            }
            $task->field_values = $this->checkFieldValues($task, $user, $values) ?: null;
            $task->save();

            return $task;
        });
    }

    /** Mục #13 (2026-11-08): nhân bản việc cấp trên kèm việc con (1 cấp) và giá trị field hợp lệ. */
    public function duplicate(User $user, Task $source): Task
    {
        if ($source->parent_id) {
            $this->fail('parent_id', 'Only top-level tasks can be duplicated.');
        }

        return DB::transaction(function () use ($user, $source) {
            $project = $source->project;
            // Rà soát L4: cột bị khóa bằng Field access thì bản sao không mang người phụ trách, ngày của cột đó
            $dates = ! $project || $project->columnEditableBy($user, 'due');
            $mine = fn (Task $t) => ! $project || ($t->assignee_id === $user->id && $project->columnEditableBy($user, 'assignee'));
            $assigneeId = $mine($source) ? $user->id : null;
            $copy = new Task([
                'title' => mb_substr($source->title.' (copy)', 0, 255),
                'description' => $source->description,
                'creator_id' => $user->id,
                'project_id' => $project?->id,
                'assignee_id' => $assigneeId,
                'status' => Task::TODO,
                'is_milestone' => $source->is_milestone,
                'start_date' => $dates ? $source->start_date : null,
                'start_time' => $dates ? $source->start_time : null,
                'due_at' => $dates ? $source->due_at : null,
                'estimate_minutes' => $source->estimate_minutes,
                'position' => $project ? $this->nextPosition('project_id', $project->id, 'position') : 0,
                'my_position' => $assigneeId ? $this->nextPosition('assignee_id', $user->id, 'my_position') : 0,
            ]);
            $allowed = Field::where(fn ($q) => $q->where('project_id', $project?->id)->orWhere('user_id', $assigneeId ? $user->id : 0))->get()
                ->filter(fn (Field $f) => $f->editableBy($user))->pluck('id')->all();
            $values = array_intersect_key($source->field_values ?? [], array_flip($allowed));
            if ($project) {
                $sec = $this->sectionField($project);
                $values[$sec->id] ??= $sec->options[0]['id'];
            }
            $copy->field_values = $values ?: null;
            if ($assigneeId) {
                $this->putInMyTasks($copy, $user);
            }
            $copy->save();

            foreach ($source->subtasks()->orderBy('id')->get() as $sub) {
                $child = new Task([
                    'title' => $sub->title,
                    'description' => $sub->description,
                    'creator_id' => $user->id,
                    'project_id' => $project?->id,
                    'parent_id' => $copy->id,
                    'assignee_id' => $mine($sub) ? $user->id : null,
                    'status' => Task::TODO,
                    'due_at' => $dates ? $sub->due_at : null,
                ]);
                $child->assignee_id && $this->putInMyTasks($child, $user); // như việc con tự nhận khi tạo (Đợt 5)
                $child->save();
            }

            return $copy;
        });
    }

    /**
     * UC21, BR18: việc nhập từ CSV vào todo ngay với người phụ trách trong tệp (người nhập chủ động phân công nên không
     * qua Inbox, Pending: ngoại lệ BR03); CsvService đã kiểm dữ liệu và chạy trong lô Import.
     */
    public function import(User $user, Project $project, array $data): Task
    {
        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'],
            'creator_id' => $user->id,
            'project_id' => $project->id,
            'assignee_id' => $data['assignee_id'],
            'status' => Task::TODO,
            'source' => 'csv',
            'position' => $this->nextPosition('project_id', $project->id, 'position'),
            'field_values' => $data['field_values'],
        ]);
        $task->due_at = $this->parseDue($data['due'], $user->timezone);
        $task->assignee_id && $this->guardColumn($project, $user, 'assignee'); // Đợt 20
        $task->due_at && $this->guardColumn($project, $user, 'due');
        $task->save();
        if ($task->assignee_id) {
            // Lưu lần hai để section My tasks của người phụ trách (field cá nhân) không vào nhật ký của dự án (BR10)
            $this->putInMyTasks($task, $task->assignee);
            $task->save();
        }

        return $task;
    }

    /**
     * UC31 (chốt 2026-11-04): email người dùng tự chuyển tiếp là việc đã phân loại nên vào todo ngay, giao cho chính họ.
     * Có dự án thì vào section đầu, cuối danh sách của dự án, chưa giao (N4); $inbox = true khi địa chỉ dự án không dùng được.
     */
    public function fromEmail(User $user, ?Project $project, bool $inbox, array $data): Task
    {
        $task = new Task($data + ['creator_id' => $user->id, 'source' => 'email', 'status' => $inbox ? Task::INBOX : Task::TODO]);
        if ($project) {
            // N4 (chốt 2026-11-18): như Asana, việc chưa giao ở section đầu của dự án, không vào My tasks của ai
            $section = $this->sectionField($project);
            $task->project_id = $project->id;
            $task->position = $this->nextPosition('project_id', $project->id, 'position');
            $task->field_values = [$section->id => $section->options[0]['id']];
            $task->save();

            return $task;
        }
        $task->assignee_id = $user->id;
        if (! $inbox) {
            $this->putInMyTasks($task, $user);
        }
        $task->save();

        return $task;
    }

    // ---------- Sửa (UC05) ----------

    public function update(Task $task, User $user, array $data): Task
    {
        return DB::transaction(function () use ($task, $user, $data) {
            $mentioned = MentionService::inHtml($task->description); // Đợt 24: ai đã được nhắc trước lần sửa
            $task->fill(array_intersect_key($data, array_flip(['title', 'description']))); // mô tả lọc ở Task::description
            if ($task->isDirty('description')) {
                app(MentionService::class)->record($task, $user, $mentioned, MentionService::inHtml($task->description));
            }
            // BR22: position chung của dự án (Biên tập trở lên, đã qua Policy); my_position riêng của người phụ trách
            if (array_key_exists('position', $data) && $task->project_id) {
                $task->position = $data['position'];
            }
            if (array_key_exists('my_position', $data) && $task->assignee_id === $user->id) {
                $task->my_position = $data['my_position'];
            }

            if (array_key_exists('project_id', $data) && $data['project_id'] != $task->project_id) {
                $this->move($task, $user, $data['project_id']);
            }
            if (array_key_exists('assignee_id', $data) && $data['assignee_id'] != $task->assignee_id) {
                $task->project && $this->guardColumn($task->project, $user, 'assignee');
                $this->assign($task, $user, $data['assignee_id']);
            }
            if (array_key_exists('is_milestone', $data)) {
                $task->is_milestone = (bool) $data['is_milestone'];
                if ($task->is_milestone && $task->isDirty('is_milestone')) {
                    $this->dropBlocks($task); // BR07: mốc không có khối giờ, không có kế hoạch
                    $task->planned_on = null;
                }
            }
            $oldDue = $task->due_at?->copy();
            $this->setDates($task, $user, $data);
            // Đợt 20: dời theo phụ thuộc (shifted) là hệ thống làm, không xét Field access
            if ($task->project && $task->isDirty(['due_at', 'start_date', 'start_time', 'repeat']) && ! isset($this->shifted[$task->id])) {
                $this->guardColumn($task->project, $user, 'due');
            }
            $this->setPlanned($task, $user, $data);
            if (array_key_exists('field_values', $data)) {
                $set = array_filter($data['field_values'], fn ($v) => $v !== null && $v !== []);
                $this->checkFieldValues($task, $user, $set);
                // Đợt 20: bỏ giá trị của field bị giới hạn cũng cần quyền
                Field::whereIn('id', array_keys(array_diff_key($data['field_values'], $set)))->whereNotNull('project_id')->get()
                    ->each(fn (Field $f) => $f->editableBy($user) || $this->fail("field_values.$f->id", 'Only the project owner and the people they chose can edit '.$f->name.'.'));
                $values = array_diff_key(array_replace($task->field_values ?? [], $set), array_diff_key($data['field_values'], $set));
                $task->field_values = $values ?: null; // null hoặc [] là bỏ giá trị
            }
            $task->save();
            if (($data['shift'] ?? true) && $oldDue && $task->due_at && ! $oldDue->eq($task->due_at)) {
                $this->shiftDependents($task, $user, $oldDue);
            }

            return $task;
        });
    }

    /**
     * Đợt 16, như "Dependency date shifting" của Asana (khảo sát 2026-11-14), cài theo dự án, tính theo ngày lịch:
     * maintain: việc chờ (chưa xong, có hạn) dời cùng số ngày hạn việc chặn vừa dời, giữ độ dài, cả hai chiều;
     * consume: chỉ khi lần dời này làm việc chờ bắt đầu vào hoặc trước hạn mới (trước đó chưa chồng) thì việc chờ sang
     * ngày ngay sau hạn mới. Dời qua update() nên chuỗi việc phía sau dời tiếp; mỗi việc dời một lần trong một thao tác.
     * Đợt 25, Work days = business (Project settings › Scheduling): đếm và dời theo ngày làm việc T2–T6, như Asana.
     */
    private function shiftDependents(Task $task, User $user, Carbon $oldDue): void
    {
        $mode = $task->project?->dependency_shift ?? 'none';
        if ($mode === 'none') {
            return;
        }
        $tz = $user->timezone;
        $day = fn ($at) => $at->copy()->tz($tz)->startOfDay();
        [$was, $now] = [$day($oldDue), $day($task->due_at)];
        $weekdays = $task->project->work_days === 'business';
        $gap = fn (Carbon $a, Carbon $b) => (int) ($weekdays ? $a->diffInWeekdays($b) : $a->diffInDays($b, false));
        $move = fn (Carbon $d, int $n) => $weekdays ? $d->copy()->addWeekdays($n) : $d->copy()->addDays($n);
        foreach ($task->blocking()->where('status', '!=', Task::DONE)->whereNotNull('due_at')->get() as $dep) {
            if (isset($this->shifted[$dep->id]) || isset($this->pinned[$dep->id])) {
                continue;
            }
            $from = $dep->start_date ? Carbon::parse($dep->start_date->toDateString(), $tz) : $day($dep->due_at);
            $days = match ($mode) {
                'maintain' => $gap($was, $now),
                'consume' => $from->lte($now) && $from->gt($was) ? $gap($from, $move($now, 1)) : 0,
            };
            if ($days === 0) {
                continue;
            }
            $this->shifted[$dep->id] = ['task' => $dep, 'before' => ['start_date' => $this->formatStart($dep), 'due' => $this->formatDue($dep->due_at, $tz)]];
            $due = $move($dep->due_at->copy()->tz($tz), $days);
            $start = $dep->start_date ? $move($dep->start_date, $days)->toDateString() : null;
            $this->update($dep, $user, ['due' => $this->formatDue($due, $tz), 'start_date' => $start ? $start.($dep->start_time ? 'T'.substr($dep->start_time, 0, 5) : '') : null]);
            if ($dep->due_at && $dep->timeBlocks()->where('end_at', '>', now())->where('end_at', '>', $dep->due_at)->exists()) {
                $this->fail('due', "“{$dep->title}” would move and has a time block planned after its new due date."); // BR25
            }
        }
    }

    private function formatStart(Task $t): ?string
    {
        return $t->start_date ? $t->start_date->toDateString().($t->start_time ? 'T'.substr($t->start_time, 0, 5) : '') : null;
    }

    /**
     * BR06, BR07: ngày bắt đầu (kèm giờ bắt đầu tùy chọn, Đợt 9) chỉ khi có hạn, không sau ngày hạn; tự bỏ khi hạn đổi làm
     * nó vô nghĩa. Lặp lại (Đợt 9) cần hạn: bỏ hạn thì bỏ lặp.
     */
    private function setDates(Task $task, User $user, array $data): void
    {
        if (array_key_exists('due', $data)) {
            $task->due_at = $this->parseDue($data['due'], $user->timezone);
        }
        if (array_key_exists('repeat', $data)) {
            if ($data['repeat'] && ! $task->due_at) {
                $this->fail('repeat', 'Set a due date before making the task repeat.');
            }
            $task->repeat = $data['repeat'] ?: null;
        }
        if (! $task->due_at) {
            $task->repeat = null;
        }
        $setStart = array_key_exists('start_date', $data) && $data['start_date'];
        if (array_key_exists('start_date', $data)) {
            [$day, $time] = array_pad(explode('T', (string) $data['start_date']), 2, null);
            $task->start_date = $day ?: null;
            $task->start_time = $day && $time ? $time : null;
        }
        if (! $task->start_date) {
            $task->start_time = null;

            return;
        }

        $dueDay = $task->due_at?->copy()->tz($user->timezone)->toDateString();
        $start = $task->start_date->toDateString();
        $problem = match (true) {
            $task->is_milestone => 'Milestones have no start date.',
            ! $dueDay => 'Set a due date before a start date.',
            $start > $dueDay => 'The start date must not be after the due date.',
            default => null,
        };
        if ($problem && $setStart) {
            $this->fail('start_date', $problem);
        }
        if ($problem || $start === $dueDay) {
            $task->start_date = null; // hạn bị dời, bị xóa, thành mốc hoặc trùng ngày hạn
            $task->start_time = null;
        }
    }

    /**
     * Thời lượng ước tính và BR23 mở rộng (2026-11-07): chỉ việc todo cấp trên, không phải mốc, mình phụ trách mới có ngày kế
     * hoạch; ngày đó (00:00 theo múi giờ người dùng) phải trước hạn, trừ việc đã quá hạn. Chỉ người phụ trách đặt hoặc bỏ.
     */
    private function setPlanned(Task $task, User $user, array $data): void
    {
        if (array_key_exists('estimate', $data) && $data['estimate'] !== $task->estimate_minutes) {
            // Đợt 17: ước lượng là của người phụ trách, như kế hoạch ngày
            if ((int) $task->assignee_id !== $user->id) {
                $this->fail('estimate', 'Only the assignee can set the estimate of a task.');
            }
            $task->estimate_minutes = $data['estimate'];
        }
        $planned = ($data['planned'] ?? null) ?: null;
        if (! array_key_exists('planned', $data) || $planned === $task->planned_on?->toDateString()) {
            return; // không đổi thì không xét (gửi lại ngày cũ khi hạn đã dời sớm hơn vẫn qua)
        }
        // Kế hoạch ngày là của người phụ trách: người khác không đặt, không bỏ (hệ thống tự bỏ khi giao lại, thành mốc, tạo khối)
        if ((int) $task->assignee_id !== $user->id) {
            $this->fail('planned', 'Only open tasks assigned to you can be planned.');
        }
        if ($planned) {
            if ($task->status !== Task::TODO || $task->is_milestone) {
                $this->fail('planned', 'Only open tasks assigned to you can be planned.');
            }
            $due = $task->due_at;
            if ($due && $due->isFuture() && Carbon::parse($data['planned'], $user->timezone)->gte($due)) {
                $this->fail('planned', 'Plan it before the due date ('.$this->dueLabel($due, $user->timezone).').');
            }
        }
        $task->planned_on = $data['planned'];
    }

    /** "Nov 9, 00:00" (hạn cả ngày: "Nov 9"; khác năm thì thêm năm) theo múi giờ người dùng. */
    public function dueLabel(Carbon $dueAt, string $tz): string
    {
        $due = $this->formatDue($dueAt, $tz);
        $local = Carbon::parse(substr($due, 0, 10));

        return $local->format($local->year === now($tz)->year ? 'M j' : 'M j, Y').(strlen($due) > 10 ? ', '.substr($due, 11) : '');
    }

    public function parseDue(?string $due, string $tz): ?Carbon
    {
        if (! $due) {
            return null;
        }
        $local = strlen($due) === 10 ? Carbon::parse("$due 23:59:59", $tz) : Carbon::parse($due, $tz)->second(0);

        return $local->utc();
    }

    public function formatDue(?Carbon $dueAt, string $tz): string
    {
        $local = $dueAt?->copy()->tz($tz);

        return ! $local ? '' : ($local->second === 59 ? $local->toDateString() : $local->format('Y-m-d\TH:i'));
    }

    /** BR05: đổi dự án hoặc chuyển về "Only me". */
    private function move(Task $task, User $user, ?int $projectId): void
    {
        if ($task->parent_id) {
            $this->fail('project_id', 'Move the parent task instead.'); // BR04: việc con theo việc cha
        }
        // Chốt 2026-10-31: đưa việc ra khỏi dự án như quyền xóa (BR14), Biên tập không lách xóa qua "Only me"
        $old = $task->project_id ? Project::find($task->project_id) : null;
        if ($old && $task->creator_id !== $user->id && $old->roleOf($user) !== ProjectMember::OWNER) {
            $this->fail('project_id', 'Only the person who created this task or the project owner can move it out of the project.');
        }
        $new = $projectId ? Project::find($projectId) : null;
        if ($projectId && ! $new?->isEditableBy($user)) {
            $this->fail('project_id', 'You cannot move tasks into that project.');
        }

        $oldFields = $task->project_id ? Field::where('project_id', $task->project_id)->pluck('id')->all() : [];
        $values = array_diff_key($task->field_values ?? [], array_flip($oldFields)); // BR10: bỏ field của dự án cũ
        $wasInbox = $task->status === Task::INBOX;
        $task->project_id = $new?->id;

        // Người phụ trách không thuộc dự án mới (hoặc về Only me) thì về người đang thao tác
        if (! $new || ($task->assignee_id && ! $new->roleOf(User::find($task->assignee_id)))) {
            $task->field_values = $values;
            $this->assign($task, $user, $user->id, force: true);
            $values = $task->field_values ?? [];
        }
        if ($new) {
            $section = $this->sectionField($new);
            $values[$section->id] = $section->options[0]['id']; // BR09: section đầu của dự án mới
            $task->position = $this->nextPosition('project_id', $new->id, 'position');
        }
        $task->field_values = $values ?: null;

        // Mục Inbox của mình được gán dự án thì sang todo, vào section đầu của dự án và của My tasks (BR02, UC10 3a)
        if ($wasInbox && $task->assignee_id === $user->id) {
            $task->status = Task::TODO;
            $task->description = $this->withEventDetails($task->description, $task->calendarEvent);
            $this->putInMyTasks($task, $user);
        }

        foreach ($task->blockedBy()->get() as $blocker) {
            $this->removeDependency($task, $blocker); // BR08: gỡ mọi liên kết
        }
        foreach ($task->blocking()->get() as $waiting) {
            $this->removeDependency($waiting, $task);
        }

        // Rà soát L2: việc con đổi người phụ trách qua assign() như việc cha, để khối giờ, kế hoạch, field cá nhân của người cũ đi theo
        foreach ($task->subtasks as $sub) {
            $pending = $sub->isPending();
            $sub->project_id = $new?->id;
            $sub->field_values = array_diff_key($sub->field_values ?? [], array_flip($oldFields)) ?: null;
            if (! $new) {
                if ($sub->assignee_id !== $user->id) {
                    $this->assign($sub, $user, $user->id, force: true); // việc cá nhân: việc con chỉ giao cho chính mình (BR04)
                }
                $pending && $sub->status = Task::TODO; // việc cá nhân không có Pending
            } elseif ($sub->assignee_id && ! $new->roleOf(User::find($sub->assignee_id))) {
                $this->assign($sub, $user, null);
            }
            $sub->save();
        }
    }

    /** BR03, BR04: đặt người phụ trách. force: do BR05 đặt lại khi đổi dự án. */
    private function assign(Task $task, User $user, ?int $assigneeId, bool $force = false): void
    {
        if (! $task->project_id && $assigneeId !== $user->id && ! $force) {
            $this->fail('assignee_id', 'Personal tasks belong to you only.');
        }
        if ($task->project_id && $assigneeId) {
            $this->requireMember(Project::find($task->project_id), $assigneeId);
        }

        $old = $task->assignee_id;
        $task->assignee_id = $assigneeId;
        if ($old) {
            // Field cá nhân và khối giờ chưa bắt đầu của người cũ (BR03, BR10)
            $mine = Field::where('user_id', $old)->pluck('id')->all();
            $task->field_values = array_diff_key($task->field_values ?? [], array_flip($mine)) ?: null;
            $this->dropBlocks($task, $old);
        }
        if ($old !== $assigneeId) {
            $task->planned_on = null; // kế hoạch ngày là của người phụ trách cũ (như khối giờ, BR03)
            $task->estimate_minutes = null; // ước lượng cũng của người cũ (Đợt 17)
        }
        if (! $task->project_id || $task->status === Task::DONE) {
            if (! $task->project_id && $assigneeId) {
                $this->putInMyTasks($task, User::find($assigneeId));
            }

            return; // việc cá nhân không qua Pending; việc xong giữ nguyên trạng thái (việc con dự án cũng Pending, Đợt 5)
        }

        if ($assigneeId && $assigneeId !== $user->id) {
            $task->status = Task::INBOX; // Pending với người được giao
        } else {
            $task->status = Task::TODO; // chưa giao, hoặc tự nhận
            if ($assigneeId) {
                $this->putInMyTasks($task, $user);
            }
        }
    }

    /** UC38 Restore this value: đặt lại một trường như khi sửa thường, nên giữ đủ BR03, BR05, BR06, BR10. */
    public function restoreValue(Task $task, User $user, string $key, mixed $value): void
    {
        match (true) {
            $key === 'status' => $value === Task::INBOX
                ? $this->fail('status', 'Tasks cannot go back to Inbox.') // BR02
                : $this->setStatus($task, $user, $value === Task::DONE ? 'complete' : 'reopen'),
            $key === 'estimate_minutes' => $this->update($task, $user, ['estimate' => $value]),
            $key === 'due_at' => $this->update($task, $user, ['due' => $this->formatDue($value ? Carbon::parse($value, 'UTC') : null, $user->timezone)]),
            str_starts_with($key, 'field_values.') => $this->update($task, $user, ['field_values' => [substr($key, 13) => $value]]),
            default => $this->update($task, $user, [$key => $value]),
        };
    }

    // ---------- Trạng thái (UC06, UC10) ----------

    /** complete, reopen (UC06); convert, accept, decline (UC10). */
    public function setStatus(Task $task, User $user, string $action): Task
    {
        $ok = match ($action) {
            'complete' => $task->status === Task::TODO,
            'reopen' => $task->status === Task::DONE,
            'convert' => $task->status === Task::INBOX && ! $task->project_id,
            'accept', 'decline' => $task->isPending() && $task->assignee_id === $user->id,
        };
        if (! $ok) {
            $this->fail('status', $task->status === Task::INBOX ? 'Sort this task out of your Inbox first.' : 'This task cannot do that now.');
        }

        return DB::transaction(function () use ($task, $user, $action) {
            match ($action) {
                'complete' => $this->complete($task, $user),
                'reopen' => $task->fill(['status' => Task::TODO, 'completed_at' => null]),
                'convert' => $this->putInMyTasks($task->fill(['status' => Task::TODO,
                    'description' => $this->withEventDetails($task->description, $task->calendarEvent)]), $user),
                'accept' => $this->putInMyTasks($task->fill(['status' => Task::TODO]), $user),
                'decline' => $task->fill(['status' => Task::TODO, 'assignee_id' => null]),
            };
            $task->save();
            if ($action === 'complete') {
                $this->notifyUnblocked($task, $user);
            }

            return $task;
        });
    }

    /**
     * Đợt 16: việc chờ $task (chưa xong) mà mọi việc nó chờ đã xong thì email người phụ trách, trừ khi chính họ vừa làm xong
     * hoặc đã tắt (Settings → Notifications). Gửi ngay; gửi lỗi không chặn việc hoàn thành.
     */
    private function notifyUnblocked(Task $task, User $user): void
    {
        $ready = $task->blocking()->where('status', Task::TODO)->whereNotNull('assignee_id')->with('assignee', 'project:id,name')->get()
            ->filter(fn ($w) => $w->assignee_id !== $user->id && $w->assignee->notify_unblocked && ! $w->assignee->is_locked && ! $w->assignee->notificationsPaused()
                // shortcut: lúc Do not disturb thì bỏ (không giữ lại gửi sau); cần thì gom vào email gom như việc được giao
                && app(ReminderService::class)->allowedAt($w->assignee, now())
                && ! $w->blockedBy()->where('status', '!=', Task::DONE)->exists());
        foreach ($ready as $w) {
            try {
                Mail::to($w->assignee)->send(new NotificationMail('unblocked', "You can start “{$w->title}”", [
                    'name' => $w->assignee->name, 'done' => $task->title, 'by' => $user->name, 'task' => $w->title,
                    'project' => $w->project?->name, 'url' => url('/projects/'.$w->project_id.'?task='.$w->id),
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /** BR28: hoàn thành trả lại giờ. Việc lặp (Đợt 9): sinh lần kế tiếp, việc vừa xong thôi lặp (như Asana). */
    private function complete(Task $task, User $user): void
    {
        if ($task->repeat && $task->due_at) {
            $this->repeatNext($task, $user);
            $task->repeat = null;
        }
        $task->fill(['status' => Task::DONE, 'completed_at' => now()]);
        $this->dropBlocks($task);
        $now = now();
        foreach ($task->timeBlocks()->where('start_at', '<=', $now)->where('end_at', '>', $now)->get() as $running) {
            $running->update(['end_at' => max($now->copy()->ceilMinutes(15), $running->start_at->copy()->addMinutes(15))]);
        }
    }

    /**
     * Lần kế tiếp của việc lặp: bản sao như Duplicate (việc con, field) cho cùng người phụ trách, giữ tiêu đề, hạn dời theo
     * kiểu lặp tính bằng múi giờ người phụ trách (giữ giờ, hạn cả ngày vẫn 23:59:59), ngày bắt đầu dời cùng số ngày.
     */
    private function repeatNext(Task $task, User $user): Task
    {
        $owner = $task->assignee ?? $user;
        $due = $task->due_at->copy()->tz($owner->timezone);
        [$kind, $arg] = array_pad(explode(':', $task->repeat), 2, '');
        $next = match ($kind) {
            'daily' => $due->copy()->addDay(),
            'monthly' => $due->copy()->addMonthNoOverflow(),
            'yearly' => $due->copy()->addYearNoOverflow(),
            // ngày gần nhất sau hạn rơi vào một thứ đã chọn (luôn tìm thấy trong 7 ngày)
            'weekly' => collect(range(1, 7))->map(fn ($n) => $due->copy()->addDays($n))
                ->first(fn ($d) => in_array((string) $d->dayOfWeek, explode(',', $arg), true)),
            // tính từ ngày xong, giữ giờ của hạn
            'periodic' => now($owner->timezone)->setTimeFrom($due)->addDays((int) $arg),
        };
        $days = (int) $due->copy()->startOfDay()->diffInDays($next->copy()->startOfDay());

        // Việc con (Đợt 5 như việc thường): lần kế tiếp là việc con mới cùng việc cha, cùng người phụ trách và field
        $copy = $this->repeated = $task->parent_id
            ? $task->replicate(['completed_at'])->fill(['status' => Task::TODO, 'creator_id' => $owner->id, 'planned_on' => null,
                'my_position' => $task->assignee_id ? $this->nextPosition('assignee_id', $task->assignee_id, 'my_position') : 0])
            : $this->duplicate($owner, $task);
        $copy->fill([
            'title' => $task->title,
            'due_at' => $next->utc(),
            'start_date' => $task->start_date?->copy()->addDays($days),
            'start_time' => $task->start_time,
            'repeat' => $task->repeat,
        ])->save();

        return $copy;
    }

    // ---------- Xóa (UC09) ----------

    /** Xóa mềm cùng việc con, bình luận, tệp trong một lô; trả batch_id cho nút Undo. */
    public function delete(Task $task): string
    {
        // Liên kết phụ thuộc giữ lại để Undo khôi phục nguyên trạng; việc trong Trash không còn chặn ai (BR08)
        return $this->audit->batch(fn () => $task->delete());
    }

    // ---------- Phụ thuộc (UC08) ----------

    public function addDependency(Task $task, Task $blocker): void
    {
        $problem = match (true) {
            ! $task->project_id || $task->project_id !== $blocker->project_id => 'Only tasks in the same project can depend on each other.',
            $task->id === $blocker->id => 'A task cannot wait for itself.',
            DB::table('task_dependencies')->where(fn ($q) => $q->where(['task_id' => $task->id, 'blocked_by_id' => $blocker->id])
                ->orWhere(fn ($q) => $q->where(['task_id' => $blocker->id, 'blocked_by_id' => $task->id])))->exists() => 'These tasks are already linked.',
            $this->waitsFor($blocker->id, $task->id) => 'This would create a loop of tasks waiting for each other.',
            default => null,
        };
        if ($problem) {
            $this->fail('blocked_by_id', $problem);
        }
        $task->blockedBy()->attach($blocker->id);
        $this->audit->record($task, 'dependency_added', null, ['blocked_by_id' => $blocker->id]);
    }

    public function removeDependency(Task $task, Task $blocker): void
    {
        if ($task->blockedBy()->detach($blocker->id)) {
            $this->audit->record($task, 'dependency_removed', ['blocked_by_id' => $blocker->id]);
        }
    }

    /** $from có (trực tiếp hoặc gián tiếp) chờ $target không (BR08). */
    private function waitsFor(int $from, int $target): bool
    {
        $seen = [];
        for ($frontier = [$from]; $frontier; ) {
            $next = DB::table('task_dependencies')->whereIn('task_id', $frontier)->pluck('blocked_by_id')->all();
            if (in_array($target, $next)) {
                return true;
            }
            $seen = array_merge($seen, $frontier);
            $frontier = array_diff(array_unique($next), $seen);
        }

        return false;
    }

    // ---------- Inbox (UC10) ----------

    /** source: assigned | email | <id nguồn lịch>; sort: newest | oldest | due. */
    public function inbox(User $user, ?string $source = null, string $sort = 'newest')
    {
        return Task::with(['project:id,name', 'calendarEvent.source:id,name', 'inboundEmail:id,task_id,sender'])->inboxOf($user)
            ->when($source === 'assigned', fn ($q) => $q->whereNotNull('project_id'))
            ->when($source === 'email', fn ($q) => $q->whereNull('project_id')->where('source', 'email'))
            ->when(is_numeric($source), fn ($q) => $q->whereHas('calendarEvent', fn ($e) => $e->where('source_id', $source)))
            ->when($sort === 'due', fn ($q) => $q->orderByRaw('due_at IS NULL')->orderBy('due_at'))
            ->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc')->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->get();
    }

    /**
     * Mục 21.5: một giao dịch, một lô nhật ký (một Undo). Quyền xét từng mục như thao tác lẻ; Pending chỉ Accept,
     * Decline (BR03). Dự án đích không cho thì cả lô bị từ chối (move báo lỗi).
     */
    public function bulkInbox(User $user, array $ids, string $action, ?int $projectId): array
    {
        $tasks = Task::inboxOf($user)->whereIn('id', $ids)->get()->keyBy('id');
        $skipped = [];
        foreach ($ids as $id) {
            $task = $tasks->get($id);
            $reason = match (true) {
                ! $task => 'It is no longer in your Inbox.',
                $task->isPending() => 'Accept or decline tasks someone gave you.',
                ! $user->can($action === 'delete' ? 'delete' : 'update', $task) => 'You cannot change this item.',
                default => null,
            };
            if ($reason) {
                $skipped[] = ['id' => $id, 'reason' => $reason];
                $tasks->forget($id);
            }
        }
        $batch = $this->audit->batch(fn () => $tasks->each(fn (Task $t) => match (true) {
            $action === 'delete' => $t->delete(),
            (bool) $projectId => $this->update($t, $user, ['project_id' => $projectId]),
            default => $this->setStatus($t, $user, 'convert'),
        }));

        return ['done' => $tasks->keys()->all(), 'skipped' => $skipped, 'batch_id' => $batch];
    }

    // ---------- Dữ liệu cho giao diện ----------

    /** Quan hệ present() cần; nạp theo lô ở presentMany(), nạp lẻ (loadMissing) khi gọi một việc. */
    private static function presentRelations(): array
    {
        return ['project:id,name', 'assignee:id,name', 'creator:id,name', 'calendarEvent.source:id,name', 'parent:id,title',
            'subtasks' => fn ($q) => $q->withCount('comments'), 'subtasks.assignee:id,name', 'blockedBy:id,title,status,due_at', 'blocking:id,title,status', 'attachments.creator:id,name'];
    }

    /** Rà soát P1: present() cho cả danh sách với số truy vấn không đổi theo số việc; kết quả giống gọi present() từng việc. */
    public function presentMany(EloquentCollection $tasks, User $viewer): \Illuminate\Support\Collection
    {
        $tasks->loadMissing(self::presentRelations())->loadCount('comments');
        $visible = $this->visibleFields($tasks->flatMap(fn ($t) => array_keys($t->field_values ?? []))->unique()->all(), $viewer);
        // bản ghi đặt người phụ trách gần nhất của mỗi việc Pending (id tăng dần nên bản sau đè bản trước)
        $pending = $tasks->filter->isPending()->pluck('id');
        $logs = $pending->isEmpty() ? collect() : $this->assignerLogs()->whereIn('auditable_id', $pending)->with('user')->oldest('id')->get()->keyBy('auditable_id');

        return $tasks->toBase()->map(fn ($t) => $this->present($t, $viewer, $visible, $logs));
    }

    /** BR10: field cá nhân của người khác không gửi xuống. */
    private function visibleFields(array $ids, User $viewer): array
    {
        return $ids ? Field::whereIn('id', $ids)->where(fn ($q) => $q->whereNotNull('project_id')->orWhere('user_id', $viewer->id))->pluck('id')->all() : [];
    }

    /** $visible, $logs: dữ liệu presentMany() đã nạp sẵn cho cả lô; gọi lẻ thì tự truy vấn. */
    public function present(Task $task, User $viewer, ?array $visible = null, ?\Illuminate\Support\Collection $logs = null): array
    {
        $task->loadMissing(self::presentRelations());
        $tz = $viewer->timezone;
        $mine = (int) $task->assignee_id === $viewer->id;
        $docs = app(DocumentService::class);
        $visible ??= $this->visibleFields(array_keys($task->field_values ?? []), $viewer);
        $log = $task->isPending() ? ($logs ? $logs->get($task->id) : $this->assignerLog($task)) : null;

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'pending' => $task->isPending(),
            'is_milestone' => $task->is_milestone,
            'start' => $task->start_date ? $task->start_date->toDateString().($task->start_time ? 'T'.substr($task->start_time, 0, 5) : '') : '',
            'repeat' => $task->repeat ?? '',
            'due' => $this->formatDue($task->due_at, $tz),
            // Đợt 17: Planned, Estimate là của người phụ trách, người khác không nhận
            'estimate' => $mine ? $task->estimate_minutes : null,
            'planned' => $mine ? ($task->planned_on?->toDateString() ?? '') : '',
            'project' => $task->project?->only('id', 'name'),
            'parent_id' => $task->parent_id,
            'parent' => $task->parent?->only('id', 'title'), // nhãn và breadcrumb ‹ việc cha (Đợt 5)
            'assignee' => $task->assignee?->only('id', 'name'),
            'creator' => $task->creator?->only('id', 'name'),
            'source' => $task->source,
            'calendar_source_id' => $task->calendarEvent?->source_id,
            'from' => $task->isPending() ? $log?->user?->name : $task->calendarEvent?->source?->name,
            'field_values' => (object) array_intersect_key($task->field_values ?? [], array_flip($visible)),
            'blocked' => $task->blockedBy->contains(fn ($b) => $b->status !== Task::DONE),
            'blocked_by' => $task->blockedBy->map(fn ($b) => $b->only('id', 'title', 'status'))->all(),
            'blocking' => $task->blocking->map(fn ($b) => $b->only('id', 'title', 'status'))->all(),
            'subtasks' => $task->subtasks->map(fn ($s) => [
                'id' => $s->id, 'title' => $s->title, 'status' => $s->status,
                'due' => $this->formatDue($s->due_at, $tz), 'assignee' => $s->assignee?->only('id', 'name'),
                'comments' => $s->comments_count ?? $s->comments()->count(),
            ])->all(),
            'files' => $task->attachments->reject->inline->map(fn ($a) => $docs->presentAttachment($a, $viewer))->values()->all(), // ảnh trong mô tả không là tệp đính kèm (Đợt 23)
            'comments_count' => $task->comments_count ?? $task->comments()->count(), // thẻ Board (Đợt 13)
            'completed_at' => $task->completed_at?->toIso8601String(),
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
            'position' => $task->position,
            'my_position' => $task->assignee_id === $viewer->id ? $task->my_position : null,
            'assigned_at' => $log?->created_at->toIso8601String(),
            'can' => [
                'update' => $viewer->can('update', $task),
                'delete' => $viewer->can('delete', $task),
                'respond' => $viewer->can('respond', $task),
            ],
        ];
    }

    /** BR03: người giao là người đặt người phụ trách gần nhất (theo audit_logs). */
    private function assignerLog(Task $task): ?AuditLog
    {
        return $this->assignerLogs()->where('auditable_id', $task->id)->latest('id')->first();
    }

    private function assignerLogs()
    {
        return AuditLog::where('auditable_type', 'task')->whereNotNull('new_values->assignee_id');
    }

    // ---------- Tiện ích ----------

    /**
     * Mục lịch rời Inbox (Convert, Convert vào dự án, UC30): chép địa điểm, link, tên môn vào cuối mô tả để không mất khi
     * sự kiện bị xóa ở nguồn. Đã chép rồi thì không chép lại.
     */
    /**
     * Đợt 12: dời ngày cả nhóm (kéo trên Timeline) trong một giao dịch. rows: [[Task, ['start_date' => , 'due' => ]]].
     * BR25: hạn mới không được sớm hơn khối giờ chưa kết thúc của việc; việc nào lỗi thì cả nhóm không dời.
     */
    public function moveDates(User $user, array $rows, bool $shift = true): \Illuminate\Support\Collection
    {
        $this->pinned = collect($rows)->mapWithKeys(fn ($r) => [$r[0]->id => true])->all();

        try {
            return $this->moveAll($user, $rows, $shift);
        } finally {
            $this->pinned = [];
        }
    }

    private function moveAll(User $user, array $rows, bool $shift): \Illuminate\Support\Collection
    {
        return DB::transaction(fn () => collect($rows)->map(function ($r) use ($user, $shift) {
            [$task, $row] = $r;
            $this->update($task, $user, ['start_date' => $row['start_date'] ?? null, 'due' => $row['due'] ?? null, 'shift' => $shift]);
            if ($task->due_at && $task->timeBlocks()->where('end_at', '>', now())->where('end_at', '>', $task->due_at)->exists()) {
                $this->fail('due', "“{$task->title}” has a time block planned after its new due date.");
            }

            return $task->fresh();
        }));
    }

    public function withEventDetails(?string $description, ?CalendarEvent $event): ?string
    {
        $link = $event?->link();
        $details = collect(['Location' => $event?->location, 'Link' => $link, 'Course' => $event?->categories])->filter();
        $lines = $details->map(fn ($v, $k) => "$k: $v")->implode("\n");
        if ($lines === '' || str_contains(Html::plain($description), $lines)) {
            return $description;
        }

        // Có link thì đổi sang HTML để link bấm được trong editor (Đợt 15); mô tả editor (Đợt 14) thêm thành đoạn văn đã thoát ký tự
        if (Html::isHtml($description) || $link) {
            $html = Html::isHtml($description) ? $description
                : collect(preg_split('/\R/', trim($description ?? '')))->filter(fn ($l) => $l !== '')->map(fn ($l) => '<p>'.e($l).'</p>')->implode('');

            return $html.$details->map(fn ($v, $k) => $k === 'Link'
                ? '<p>Link: <a href="'.e($v).'">'.e($v).'</a></p>' // Html::clean chỉ giữ href; Tiptap tự mở tab mới
                : '<p>'.e("$k: $v").'</p>')->implode('');
        }

        return trim($description ?? '') === '' ? $lines : rtrim($description)."\n\n".$lines;
    }

    /** Vào section đầu và cuối thứ tự My tasks của người phụ trách (BR09, BR22). */
    private function putInMyTasks(Task $task, User $owner): void
    {
        $section = $this->sectionField($owner);
        $values = $task->field_values ?? [];
        $values[$section->id] ??= $section->options[0]['id'];
        $task->field_values = $values;
        $task->my_position ??= $this->nextPosition('assignee_id', $owner->id, 'my_position');
    }

    private function sectionField(Project|User $owner): Field
    {
        return $owner->fields()->where('system_key', Field::SECTION)->firstOrFail();
    }

    private function nextPosition(string $column, int $id, string $order): int
    {
        return (int) Task::where($column, $id)->max($order) + 1;
    }

    /** Khối giờ chưa bắt đầu của việc (của một người, hoặc mọi người). */
    private function dropBlocks(Task $task, ?int $userId = null): void
    {
        $blocks = $task->timeBlocks()->where('start_at', '>', now())->when($userId, fn ($q) => $q->where('user_id', $userId))->get();
        if ($blocks->isNotEmpty()) {
            $this->audit->batch(fn () => $blocks->each->delete()); // BR39: xóa khối giờ được ghi
        }
    }

    private function requireMember(Project $project, int $userId): void
    {
        $role = $project->roleOf(User::find($userId));
        if (! $role) {
            $this->fail('assignee_id', 'This person is not a member of the project.');
        }
        if ($role === ProjectMember::VIEWER) {
            $this->fail('assignee_id', 'Viewers can’t be given tasks. Make them an editor first.'); // chốt 2026-10-31, như BR18
        }
    }

    /** BR10: field của dự án (việc dự án), hoặc field cá nhân của chính mình trên việc mình phụ trách; giá trị đúng kiểu; Field access (Đợt 20). */
    private function checkFieldValues(Task $task, User $user, array $values): array
    {
        $fields = Field::whereIn('id', array_keys($values))->get()->keyBy('id');
        foreach ($values as $id => $value) {
            $field = $fields[$id] ?? null;
            $allowed = $field && (($task->project_id && $field->project_id === $task->project_id)
                || ($field->user_id === $user->id && $task->assignee_id === $user->id));
            // Đợt 20: field dự án bị giới hạn (chỉ Chủ dự án hoặc người được chọn)
            if ($allowed && $field->project_id && ! $field->editableBy($user)) {
                $this->fail("field_values.$id", 'Only the project owner and the people they chose can edit '.$field->name.'.');
            }
            $options = array_column($field?->options ?? [], 'id');
            $valid = match ($field?->type) {
                'single_select' => is_string($value) && in_array($value, $options),
                'multi_select' => is_array($value) && ! array_diff($value, $options),
                'number' => is_numeric($value) && ($field->system_key !== Field::POINTS || $value >= 0),
                'text' => is_string($value) && mb_strlen($value) <= 1000,
                'date' => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value),
                default => false,
            };
            if (! $allowed || ! $valid) {
                $this->fail("field_values.$id", 'This section, field or option no longer exists, or the value is not valid.');
            }
        }

        return $values;
    }

    /** Đợt 20: Field access của cột có sẵn (Assignee, Due date). */
    private function guardColumn(Project $project, User $user, string $key): void
    {
        if (! $project->columnEditableBy($user, $key)) {
            $this->fail($key === 'due' ? 'due' : 'assignee_id', 'Only the project owner and the people they chose can change the '.($key === 'due' ? 'dates' : 'assignee').' here.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
