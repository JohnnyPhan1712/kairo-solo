<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Dòng của My timesheet một tuần mà người dùng tự thêm (Add project, Add task, Copy tasks) hoặc bỏ đi (Remove from timesheet,
 * Clear timesheet; `removed`), như Asana (BR07.05). `project_id` trống là nhóm My tasks; `task_id` trống là dòng của cả dự án.
 */
#[Fillable(['user_id', 'week', 'project_id', 'task_id', 'removed'])]
class TimesheetRow extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['removed' => 'boolean'];
    }
}
