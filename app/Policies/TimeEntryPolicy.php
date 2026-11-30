<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;

/**
 * Ghi giờ (UC07.01, BR07.01): việc có Actual time với mình (Task::tracksTimeFor: dự án bật Time tracking, hoặc Time tracking của My tasks
 * và mình phụ trách); xem khi xem được việc, ghi khi sửa được việc (dự án chưa lưu trữ). Người ghi sửa, xóa giờ của mình; Chủ dự án
 * sửa, xóa giờ của mọi người ở dự án bật Time tracking; trừ khi việc đang trong Trash.
 */
class TimeEntryPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return $task->tracksTimeFor($user) && ($task->project ? (bool) $task->project->roleOf($user) : (int) $task->assignee_id === $user->id);
    }

    public function create(User $user, Task $task): bool
    {
        return $task->tracksTimeFor($user) && ($task->project ? $task->project->isEditableBy($user) : (int) $task->assignee_id === $user->id);
    }

    /** General work on project: dự án bật Time tracking mình sửa được. */
    public function createGeneral(User $user, Project $project): bool
    {
        return $project->time_tracking && $project->isEditableBy($user);
    }

    /** Sửa và xóa cùng một luật; xét dự án của lần ghi, không phải dự án hiện tại của việc. */
    public function update(User $user, TimeEntry $entry): bool
    {
        $project = $entry->project;
        $allowed = $entry->user_id === $user->id
            ? ($project ? $project->isEditableBy($user) && ($project->time_tracking || $user->time_tracking) : $user->time_tracking)
            : $project?->time_tracking && $project->isEditableBy($user) && $project->roleOf($user) === ProjectMember::OWNER;

        return $allowed && ($entry->general || ! $entry->task_id || $entry->task);
    }
}
