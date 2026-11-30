<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Bản sao của việc: Duplicate (mục #13) và lần kế tiếp của việc lặp (Đợt 9). Tách từ TaskService (rà soát H2). */
class TaskCopyService
{
    /** Mục #13 (2026-11-08): nhân bản việc cấp trên kèm việc con (1 cấp) và giá trị field hợp lệ. */
    public function duplicate(User $user, Task $source): Task
    {
        if ($source->parent_id) {
            throw ValidationException::withMessages(['parent_id' => 'Only top-level tasks can be duplicated.']);
        }

        return DB::transaction(function () use ($user, $source) {
            $project = $source->project;
            // Rà soát L4: cột bị khóa bằng Field access thì bản sao không mang người phụ trách, ngày của cột đó
            $dates = ! $project || $project->columnEditableBy($user, 'due');
            $estimate = ! $project || $project->columnEditableBy($user, 'estimate'); // D11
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
                'estimate_minutes' => $estimate ? $source->estimate_minutes : null,
                'position' => $project ? Task::nextPosition('project_id', $project->id, 'position') : 0,
                'my_position' => $assigneeId ? Task::nextPosition('assignee_id', $user->id, 'my_position') : 0,
            ]);
            $allowed = Field::where(fn ($q) => $q->where('project_id', $project?->id)->orWhere('user_id', $assigneeId ? $user->id : 0))->get()
                ->filter(fn (Field $f) => $f->editableBy($user))->pluck('id')->all();
            $values = array_intersect_key($source->field_values ?? [], array_flip($allowed));
            if ($project) {
                $sec = Field::sectionOf($project);
                $values[$sec->id] ??= $sec->options[0]['id'];
            }
            $copy->field_values = $values ?: null;
            if ($assigneeId) {
                $copy->putInMyTasks($user);
            }
            $copy->save();

            foreach ($source->subtasks as $sub) {
                $child = new Task([
                    'title' => $sub->title,
                    'description' => $sub->description,
                    'creator_id' => $user->id,
                    'project_id' => $project?->id,
                    'parent_id' => $copy->id,
                    'position' => $sub->position,
                    'assignee_id' => $mine($sub) ? $user->id : null,
                    'status' => Task::TODO,
                    'due_at' => $dates ? $sub->due_at : null,
                    'estimate_minutes' => $estimate ? $sub->estimate_minutes : null,
                ]);
                $child->assignee_id && $child->putInMyTasks($user); // như việc con tự nhận khi tạo (Đợt 5)
                $child->save();
            }

            return $copy;
        });
    }

    /**
     * Lần kế tiếp của việc lặp: bản sao như Duplicate (việc con, field) cho cùng người phụ trách, giữ tiêu đề, hạn dời theo
     * kiểu lặp (TaskDates::REPEAT_RULE) tính bằng múi giờ người phụ trách (giữ giờ, hạn cả ngày vẫn 23:59:59), ngày bắt đầu
     * dời cùng số ngày.
     */
    public function repeat(Task $task, User $user): Task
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
        $copy = $task->parent_id
            ? $task->replicate(['completed_at'])->fill(['status' => Task::TODO, 'creator_id' => $owner->id, 'planned_on' => null,
                'my_position' => $task->assignee_id ? Task::nextPosition('assignee_id', $task->assignee_id, 'my_position') : 0])
            : $this->duplicate($owner, $task);
        $copy->fill([
            'title' => $task->title,
            'due_at' => $next->utc(),
            'start_date' => $task->start_date?->copy()->addDays($days),
            'start_time' => $task->start_time,
            'repeat' => $task->repeat,
            'estimate_minutes' => $task->estimate_minutes,
        ])->save();
        // như Asana: lần kế tiếp giữ người theo dõi (follow chỉ giữ người còn là thành viên)
        app(CollaboratorService::class)->follow($copy, DB::table('task_collaborators')->where('task_id', $task->id)->pluck('user_id'));

        return $copy;
    }
}
