<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Field;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Support\Html;
use App\Support\TaskDates;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Việc và Inbox (UC02.01, UC02.03–UC02.06, UC02.08–UC12.03). Phụ trách: Quân. Rà soát H2 tách: dạng JSON (TaskPresenter), ngày và luật ngày
 * (App\Support\TaskDates), liên kết phụ thuộc (TaskDependencyService), Duplicate và việc lặp (TaskCopyService), Inbox
 * (InboxService), Import CSV (CsvService), Email to task (EmailToTaskService).
 */
class TaskService
{
    const SHIFTS = ['none', 'maintain', 'consume'];

    public function __construct(private AuditService $audit, private TaskDependencyService $dependencies, private TaskCopyService $copies) {}

    // ---------- Tạo (UC02.01, UC02.05) ----------

    public function create(User $user, array $data): Task
    {
        $parent = isset($data['parent_id']) ? Task::findOrFail($data['parent_id']) : null;
        if ($parent?->parent_id) {
            $this->fail('parent_id', 'Subtasks cannot have their own subtasks.'); // BR02.09: một cấp
        }
        $project = ($projectId = $parent ? $parent->project_id : ($data['project_id'] ?? null)) ? Project::findOrFail($projectId) : null;

        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'] ?? null, // lọc ở Task::description (Đợt 14)
            'creator_id' => $user->id,
            'project_id' => $project?->id,
            'parent_id' => $parent?->id,
            'status' => Task::TODO, // BR02.01: tự thêm thì todo ngay
            'is_milestone' => (bool) ($data['is_milestone'] ?? false),
        ]);
        // Dự án: việc cấp trên chưa giao ai, việc con giao được cho thành viên; việc cá nhân: người tạo (BR02.09, BR04.03)
        $task->assignee_id = ! $project ? $user->id : ($parent ? ($data['assignee_id'] ?? null) : null);
        if ($project && $task->assignee_id) {
            $this->requireMember($project, $task->assignee_id);
        }
        TaskDates::setDates($task, $user, $data);
        TaskDates::setPlanned($task, $user, $data);
        if ($project) { // Đợt 20: việc mới mang người phụ trách, ngày của cột bị khóa
            $task->assignee_id && $this->guardColumn($project, $user, 'assignee');
            ($task->due_at || $task->start_date) && $this->guardColumn($project, $user, 'due');
            $task->estimate_minutes && $this->guardColumn($project, $user, 'estimate');
        }

        return DB::transaction(function () use ($task, $user, $project, $parent, $data) {
            $values = $data['field_values'] ?? [];
            if (! $parent) {
                $section = Field::sectionOf($project ?? $user); // vào section được chọn hoặc section đầu (BR04.03)
                $values[$section->id] ??= $section->options[0]['id'];
                $project ? $task->position = Task::nextPosition('project_id', $project->id, 'position')
                    : $task->my_position = Task::nextPosition('assignee_id', $user->id, 'my_position');
            } else {
                $task->position = Task::nextPosition('parent_id', $parent->id, 'position'); // cuối danh sách việc con (2026-11-22)
            }
            $task->field_values = $this->checkFieldValues($task, $user, $values) ?: null;
            if ($parent && $task->assignee_id) { // việc con được giao: vào My tasks người phụ trách ngay (Đợt 5; 2026-11-19 bỏ Pending)
                $task->putInMyTasks(User::find($task->assignee_id)); // section của người khác: thêm sau khi kiểm field của người tạo
            }
            $task->save();

            return $task;
        });
    }

    // ---------- Sửa (UC02.03) ----------

    /**
     * Trả [việc chờ bị dời theo (Đợt 16): [id => ['task' => Task, 'before' => ngày cũ]], batch_id]. batch_id chỉ có khi đổi dự
     * án (kế hoạch Undo bước 6: toast "Moved to … · Undo" gỡ cả lô); sửa thường không mở lô để giữ gộp nhật ký 5 phút (BR15.01).
     *
     * @return array{0: array, 1: ?string}
     */
    public function update(Task $task, User $user, array $data): array
    {
        $shifted = [];
        $run = function () use ($task, $user, $data, &$shifted) {
            if (array_key_exists('field_values', $data)) { // Q8: khóa dòng, đọc lại để hai lần sửa hai field từ bản cũ không ghi đè nhau
                $task->field_values = Task::whereKey($task->id)->lockForUpdate()->sole()->field_values;
                $task->syncOriginalAttribute('field_values');
            }
            $this->edit($task, $user, $data, $shifted);
        };
        if (! array_key_exists('project_id', $data) || $data['project_id'] == $task->project_id) {
            DB::transaction($run);

            return [$shifted, null];
        }

        return [$shifted, $this->audit->batch(function () use ($task, $run) {
            // position, my_position, planned_on không ghi nhật ký (BR04.02, BR15.01): ghi riêng dòng "moved" như movePage để Undo về đúng chỗ
            $place = fn (Task $t) => array_intersect_key($t->getAttributes(), array_flip(['position', 'my_position', 'planned_on']));
            $from = $task->project_id;
            $family = $task->subtasks()->get()->prepend($task);
            $old = $family->map($place);
            $run();
            $family->each(fn (Task $t, $i) => $place($t->refresh()) == $old[$i] || $this->audit->record($t, 'moved', $old[$i], $place($t), $from));
        })];
    }

    /** $shifted: việc đã dời theo trong thao tác này (mỗi việc dời một lần); $pinned: việc thao tác tự đặt ngày (moveDates). */
    private function edit(Task $task, User $user, array $data, array &$shifted, array $pinned = []): void
    {
        $mentioned = MentionService::inHtml($task->description); // Đợt 24: ai đã được nhắc trước lần sửa
        $task->fill(array_intersect_key($data, array_flip(['title', 'description']))); // mô tả lọc ở Task::description
        if ($task->isDirty('description')) {
            app(MentionService::class)->record($task, $user, $mentioned, MentionService::inHtml($task->description));
        }
        // BR04.02: position chung của dự án (Biên tập trở lên, đã qua Policy); my_position riêng của người phụ trách
        if (array_key_exists('position', $data) && ($task->project_id || $task->parent_id)) { // việc con: thứ tự trong việc cha, kể cả việc cá nhân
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
                $this->dropBlocks($task); // BR02.10: mốc không có khối giờ, không có kế hoạch
                $task->planned_on = null;
            }
        }
        $oldDue = $task->due_at?->copy();
        TaskDates::setDates($task, $user, $data);
        // Đợt 20: dời theo phụ thuộc (shifted) là hệ thống làm, không xét Field access
        if ($task->project && $task->isDirty(['due_at', 'start_date', 'start_time', 'repeat']) && ! isset($shifted[$task->id])) {
            $this->guardColumn($task->project, $user, 'due');
        }
        TaskDates::setPlanned($task, $user, $data);
        if ($task->project && $task->isDirty('estimate_minutes')) {
            $this->guardColumn($task->project, $user, 'estimate');
        }
        if (array_key_exists('field_values', $data)) {
            $set = array_filter($data['field_values'], fn ($v) => $v !== null && $v !== []);
            $set = $this->checkFieldValues($task, $user, $set);
            // Đợt 20: bỏ giá trị của field bị giới hạn cũng cần quyền
            Field::whereIn('id', array_keys(array_diff_key($data['field_values'], $set)))->whereNotNull('project_id')->get()
                ->each(fn (Field $f) => $f->editableBy($user) || $this->fail("field_values.$f->id", 'Only the project owner and the people they chose can edit '.$f->name.'.'));
            $values = array_diff_key(array_replace($task->field_values ?? [], $set), array_diff_key($data['field_values'], $set));
            $task->field_values = $values ?: null; // null hoặc [] là bỏ giá trị
        }
        $task->save();
        if (($data['shift'] ?? true) && $oldDue && $task->due_at && ! $oldDue->eq($task->due_at)) {
            $this->shiftDependents($task, $user, $oldDue, $shifted, $pinned);
        }
    }

    /**
     * Đợt 16, như "Dependency date shifting" của Asana (khảo sát 2026-11-14), cài theo dự án, tính theo ngày lịch:
     * maintain: việc chờ (chưa xong, có hạn) dời cùng số ngày hạn việc chặn vừa dời, giữ độ dài, cả hai chiều;
     * consume: chỉ khi lần dời này làm việc chờ bắt đầu vào hoặc trước hạn mới (trước đó chưa chồng) thì việc chờ sang
     * ngày ngay sau hạn mới. Dời qua edit() nên chuỗi việc phía sau dời tiếp; mỗi việc dời một lần trong một thao tác.
     * Đợt 25, Work days = business (Project settings › Scheduling): đếm và dời theo ngày làm việc T2–T6, như Asana.
     */
    private function shiftDependents(Task $task, User $user, Carbon $oldDue, array &$shifted, array $pinned): void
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
            if (isset($shifted[$dep->id]) || isset($pinned[$dep->id])) {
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
            $shifted[$dep->id] = ['task' => $dep, 'before' => ['start_date' => TaskDates::formatStart($dep), 'due' => TaskDates::formatDue($dep->due_at, $tz)]];
            $due = $move($dep->due_at->copy()->tz($tz), $days);
            $start = $dep->start_date ? $move($dep->start_date, $days)->toDateString() : null;
            $this->edit($dep, $user, ['due' => TaskDates::formatDue($due, $tz), 'start_date' => TaskDates::formatStart($dep, $start)], $shifted, $pinned);
            if ($dep->due_at && $dep->timeBlocks()->where('end_at', '>', now())->where('end_at', '>', $dep->due_at)->exists()) {
                $this->fail('due', "“{$dep->title}” would move and has a time block planned after its new due date."); // BR06.04
            }
        }
    }

    /**
     * Đợt 12: dời ngày cả nhóm (kéo trên Timeline) trong một giao dịch. rows: [[Task, ['start_date' => , 'due' => ]]].
     * BR06.04: hạn mới không được sớm hơn khối giờ chưa kết thúc của việc; việc nào lỗi thì cả nhóm không dời.
     * Trả [việc đã dời (bản mới), việc chờ bị dời theo như update()].
     */
    public function moveDates(User $user, array $rows, bool $shift = true): array
    {
        $pinned = collect($rows)->mapWithKeys(fn ($r) => [$r[0]->id => true])->all();
        $shifted = [];
        // không dùng fn (): fn chép $shifted theo giá trị
        $moved = DB::transaction(function () use ($rows, $user, $shift, $pinned, &$shifted) {
            return collect($rows)->map(function ($r) use ($user, $shift, $pinned, &$shifted) {
                [$task, $row] = $r;
                $this->edit($task, $user, ['start_date' => $row['start_date'] ?? null, 'due' => $row['due'] ?? null, 'shift' => $shift], $shifted, $pinned);
                if ($task->due_at && $task->timeBlocks()->where('end_at', '>', now())->where('end_at', '>', $task->due_at)->exists()) {
                    $this->fail('due', "“{$task->title}” has a time block planned after its new due date.");
                }

                return $task->fresh();
            });
        });

        return [$moved, $shifted];
    }

    /**
     * 2026-11-19, như Convert to › Subtask và Remove as subtask của Asana (kể cả kéo thả ở List, Timeline).
     * Việc con luôn ở dự án của việc cha (BR02.09): cha ở nơi khác thì chuyển nơi như move() (BR02.05, BR04.04).
     * Bỏ làm việc con: về cùng section, ngay sau việc cha cũ. Chạy trong AuditService::batch để Undo khôi phục đủ cả phụ thuộc.
     */
    public function setParent(Task $task, User $user, ?Task $parent): ?string
    {
        if ($parent?->id === $task->parent_id) {
            return null;
        }

        return $this->audit->batch(function () use ($task, $user, $parent) {
            $place = fn (Task $t) => array_intersect_key($t->getAttributes(), array_flip(['position', 'my_position', 'planned_on']));
            $from = $task->project_id;
            $oldPlace = $place($task);
            $old = $task->parent_id ? Task::find($task->parent_id) : null;
            if (! $parent) {
                $task->parent_id = null;
                if ($task->project) {
                    $section = $this->editableSection($task->project, $user);
                    $task->field_values = [$section->id => $old->field_values[$section->id] ?? $section->options[0]['id']] + ($task->field_values ?? []);
                    $next = Task::where('project_id', $task->project_id)->whereNull('parent_id')->where('position', '>', $old->position)->min('position');
                    $task->position = $next === null ? $old->position + 1 : ($old->position + $next) / 2;
                }
                if ($place($task) != $oldPlace) {
                    $this->audit->record($task, 'moved', $oldPlace, $place($task), $from);
                }
                $task->save();

                return;
            }
            if ($parent->id === $task->id || $parent->parent_id) {
                $this->fail('parent_id', 'Subtasks cannot have their own subtasks.'); // BR02.09: một cấp
            }
            if ($user->cannot('update', $parent)) { // kiểm ở đây vì Restore this value cũng đi qua hàm này
                $this->fail('parent_id', 'You cannot add subtasks to that task.');
            }
            if ($task->subtasks()->exists()) {
                $this->fail('parent_id', 'This task has its own subtasks. Move or remove them first.');
            }
            if ($parent->project_id !== $task->project_id) {
                $task->parent_id = null; // move() chỉ nhận việc cấp trên
                $this->move($task, $user, $parent->project_id);
            }
            if ($task->project) { // section chỉ của việc cấp trên (BR04.03); ngày, kế hoạch, khối giờ giữ nguyên (việc con như việc, BR02.09)
                $task->field_values = array_diff_key($task->field_values ?? [], [$this->editableSection($task->project, $user)->id => 0]) ?: null;
            }
            $task->fill(['parent_id' => $parent->id, 'position' => Task::nextPosition('parent_id', $parent->id, 'position')]);
            if ($place($task) != $oldPlace) {
                $this->audit->record($task, 'moved', $oldPlace, $place($task), $from); // ghi trước save() để dòng updated (parent_id) đứng cuối
            }
            $task->save();
        });
    }

    private function editableSection(Project $project, User $user): Field
    {
        $section = Field::sectionOf($project);

        return $section->editableBy($user) ? $section : $this->fail('parent_id', 'Only the project owner and the people they chose can edit '.$section->name.'.');
    }

    /** BR02.05: đổi dự án hoặc chuyển về "Only me". */
    private function move(Task $task, User $user, ?int $projectId): void
    {
        if ($task->parent_id) {
            $this->fail('project_id', 'Move the parent task instead.'); // BR02.09: việc con theo việc cha
        }
        // Chốt 2026-10-31, giữ ở 2026-11-24 khi Biên tập đã xóa được mọi việc: việc ra khỏi dự án (về "Only me" hay sang dự
        // án khác) thì Chủ dự án không thấy và không Restore được ở Activity như việc bị xóa, nên chỉ người tạo hoặc Chủ dự án
        $old = $task->project_id ? Project::find($task->project_id) : null;
        if ($old && $task->creator_id !== $user->id && $old->roleOf($user) !== ProjectMember::OWNER) {
            $this->fail('project_id', 'Only the person who created this task or the project owner can move it out of the project.');
        }
        $new = $projectId ? Project::find($projectId) : null;
        if ($projectId && ! $new?->isEditableBy($user)) {
            $this->fail('project_id', 'You cannot move tasks into that project.');
        }

        $oldFields = $task->project_id ? Field::where('project_id', $task->project_id)->pluck('id')->all() : [];
        $values = array_diff_key($task->field_values ?? [], array_flip($oldFields)); // BR04.04: bỏ field của dự án cũ
        $task->project_id = $new?->id;

        // Người phụ trách không làm được ở dự án mới: Biên tập trở lên (hoặc về Only me) thì về người đang thao tác
        if (! $new || ($task->assignee_id && ! in_array($new->roleOf(User::find($task->assignee_id)), ProjectMember::WORKERS, true))) {
            $task->field_values = $values;
            $this->assign($task, $user, $user->id, force: true);
            $values = $task->field_values ?? [];
        }
        if ($new) {
            $section = Field::sectionOf($new);
            $values[$section->id] = $section->options[0]['id']; // BR04.03: section đầu của dự án mới
            $task->position = Task::nextPosition('project_id', $new->id, 'position');
        }
        $task->field_values = $values ?: null;

        foreach ($task->blockedBy()->get() as $blocker) {
            $this->dependencies->remove($task, $blocker); // BR02.11: gỡ mọi liên kết
        }
        foreach ($task->blocking()->get() as $waiting) {
            $this->dependencies->remove($waiting, $task);
        }

        // Rà soát L2: việc con đổi người phụ trách qua assign() như việc cha, để khối giờ, kế hoạch, field cá nhân của người cũ đi theo
        foreach ($task->subtasks as $sub) {
            $sub->project_id = $new?->id;
            $sub->field_values = array_diff_key($sub->field_values ?? [], array_flip($oldFields)) ?: null;
            if (! $new) {
                if ($sub->assignee_id !== $user->id) {
                    $this->assign($sub, $user, $user->id, force: true); // việc cá nhân: việc con chỉ giao cho chính mình (BR02.09)
                }
            } elseif ($sub->assignee_id && ! in_array($new->roleOf(User::find($sub->assignee_id)), ProjectMember::WORKERS, true)) {
                $this->assign($sub, $user, null);
            }
            $sub->save();
        }
        app(CollaboratorService::class)->moved([$task->id, ...$task->subtasks->modelKeys()], $new?->id); // 2026-12-01
    }

    /** BR02.03, BR02.09: đặt người phụ trách. force: do BR02.05 đặt lại khi đổi dự án. */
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
            // Field cá nhân và khối giờ chưa bắt đầu của người cũ (BR02.03, BR04.04)
            $mine = Field::where('user_id', $old)->pluck('id')->all();
            $task->field_values = array_diff_key($task->field_values ?? [], array_flip($mine)) ?: null;
            $this->dropBlocks($task, $old);
        }
        if ($old !== $assigneeId) {
            $task->planned_on = null; // kế hoạch ngày là của người phụ trách cũ (như khối giờ, BR02.03)
            $task->my_position = null; // thứ tự My tasks của người cũ: người mới nhận ở cuối danh sách của họ
        }
        // 2026-11-19 (bỏ Pending, như Asana): giao là vào thẳng My tasks người được giao, dòng "assigned" ở Inbox (Task::booted)
        if ($assigneeId) {
            $task->putInMyTasks(User::find($assigneeId));
        }
    }

    /** UC15.02 Restore this value: đặt lại một trường như khi sửa thường, nên giữ đủ BR02.03, BR02.05, BR02.06, BR04.04. */
    public function restoreValue(Task $task, User $user, string $key, mixed $value): void
    {
        match (true) {
            $key === 'status' => $this->setStatus($task, $user, $value === Task::DONE ? 'complete' : 'reopen'),
            $key === 'estimate_minutes' => $this->update($task, $user, ['estimate' => $value]),
            $key === 'parent_id' => $this->setParent($task, $user, $value ? Task::findOrFail($value) : null),
            $key === 'due_at' => $this->update($task, $user, ['due' => TaskDates::formatDue($value ? Carbon::parse($value, 'UTC') : null, $user->timezone)]),
            str_starts_with($key, 'field_values.') => $this->update($task, $user, ['field_values' => [substr($key, 13) => $value]]),
            default => $this->update($task, $user, [$key => $value]),
        };
    }

    // ---------- Trạng thái (UC02.04, UC12.03) ----------

    /**
     * complete, reopen (UC02.04). Trả [lần kế tiếp vừa sinh khi hoàn thành việc lặp (Đợt 9) hoặc null, batch_id]: khối giờ bị
     * xóa, bị cắt, lần kế tiếp, dòng Inbox unblocked chung một lô để toast Undo trả lại hết (kế hoạch Undo bước 5).
     *
     * @return array{0: ?Task, 1: string}
     */
    public function setStatus(Task $task, User $user, string $action): array
    {
        $ok = match ($action) {
            'complete' => $task->status === Task::TODO,
            'reopen' => $task->status === Task::DONE,
        };
        if (! $ok) {
            $this->fail('status', 'This task cannot do that now.');
        }

        $next = null;
        $batch = $this->audit->batch(function () use ($task, $user, $action, &$next) {
            match ($action) {
                'complete' => $next = $this->complete($task, $user),
                'reopen' => $task->fill(['status' => Task::TODO, 'completed_at' => null]),
            };
            $task->save();
            if ($action === 'complete') {
                $this->dependencies->notifyUnblocked($task, $user);
                // 2026-12-01, như Asana: collaborator được báo việc xong (Undo xóa dòng theo batch_id)
                foreach (CollaboratorService::recipients($task, $user->id) as $id) {
                    InboxNotification::send($id, 'completed', $task, $user->id, ['batch_id' => $this->audit->batchId()]);
                }
            }
        });

        return [$next, $batch];
    }

    /** BR06.05: hoàn thành trả lại giờ. Việc lặp (Đợt 9): sinh lần kế tiếp (trả về), việc vừa xong thôi lặp (như Asana). */
    private function complete(Task $task, User $user): ?Task
    {
        $next = null;
        if ($task->repeat && $task->due_at) {
            $next = $this->copies->repeat($task, $user);
            $task->repeat = null;
        }
        $task->fill(['status' => Task::DONE, 'completed_at' => now()]);
        $this->dropBlocks($task);
        $now = now();
        foreach ($task->timeBlocks()->where('start_at', '<=', $now)->where('end_at', '>', $now)->get() as $running) {
            $end = $running->getRawOriginal('end_at');
            $running->update(['end_at' => max($now->copy()->ceilMinutes(15), $running->start_at->copy()->addMinutes(15))]);
            // TimeBlock chỉ tự ghi lúc xóa: ghi tay giờ kết thúc cũ để Undo kéo dài lại khối đang chạy
            $this->audit->record($running, 'updated', ['end_at' => $end], ['end_at' => $running->getRawOriginal('end_at')]);
        }

        return $next;
    }

    // ---------- Xóa (UC02.08) ----------

    /** Xóa mềm cùng việc con, bình luận, tệp trong một lô; trả batch_id cho nút Undo. */
    public function delete(Task $task): string
    {
        // Liên kết phụ thuộc giữ lại để Undo khôi phục nguyên trạng; việc trong Trash không còn chặn ai (BR02.11)
        return $this->audit->batch(fn () => $task->delete());
    }

    // ---------- Tiện ích ----------

    /**
     * Mục lịch rời Inbox (Convert, Convert vào dự án, UC13.03): chép địa điểm, link, tên môn vào cuối mô tả để không mất khi
     * sự kiện bị xóa ở nguồn. Đã chép rồi thì không chép lại.
     */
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

    /** Khối giờ chưa bắt đầu của việc (của một người, hoặc mọi người). */
    private function dropBlocks(Task $task, ?int $userId = null): void
    {
        $blocks = $task->timeBlocks()->where('start_at', '>', now())->when($userId, fn ($q) => $q->where('user_id', $userId))->get();
        if ($blocks->isNotEmpty()) {
            $this->audit->batch(fn () => $blocks->each->delete()); // BR15.01: xóa khối giờ được ghi
        }
    }

    private function requireMember(Project $project, int $userId): void
    {
        $role = $project->roleOf(User::find($userId));
        if (! $role) {
            $this->fail('assignee_id', 'This person is not a member of the project.');
        }
        if (! in_array($role, ProjectMember::WORKERS)) {
            $this->fail('assignee_id', 'Commenters and viewers can’t be given tasks. Make them an editor first.'); // chốt 2026-10-31, như BR13.14
        }
    }

    /** BR04.04: field của dự án (việc dự án), hoặc field cá nhân của chính mình trên việc mình phụ trách; giá trị đúng kiểu; Field access (Đợt 20). */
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
            if ($field?->type === 'people' && is_array($value)) { // id người dạng chuỗi, không trùng
                $value = $values[$id] = array_values(array_unique(array_map(fn ($v) => is_scalar($v) ? (string) $v : '', $value)));
            }
            $options = array_column($field?->options ?? [], 'id');
            $valid = match ($field?->type) {
                'single_select' => is_string($value) && in_array($value, $options),
                'multi_select' => is_array($value) && ! array_diff($value, $options),
                'number' => is_numeric($value) && ($field->system_key !== Field::POINTS || $value >= 0),
                'text' => is_string($value) && mb_strlen($value) <= 1000,
                // Người đã rời dự án thì giữ được giá trị cũ, không chọn mới được
                'people' => is_array($value) && ! array_diff($value, $field->peopleIds(), (array) ($task->field_values[$id] ?? [])),
                'date' => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value),
                default => false,
            };
            if (! $allowed || ! $valid) {
                $this->fail("field_values.$id", 'This section, field or option no longer exists, or the value is not valid.');
            }
        }

        return $values;
    }

    /** Đợt 20: Field access của cột có sẵn (Project::LOCKABLE); Import CSV cũng dùng. */
    public function guardColumn(Project $project, User $user, string $key): void
    {
        if (! $project->columnEditableBy($user, $key)) {
            [$input, $name] = ['assignee' => ['assignee_id', 'assignee'], 'due' => ['due', 'dates'], 'estimate' => ['estimate', 'estimate']][$key];
            $this->fail($input, "Only the project owner and the people they chose can change the $name here.");
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
