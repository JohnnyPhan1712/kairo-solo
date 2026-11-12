<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Tạo (POST) và sửa (PATCH) việc; quyền kiểm tra ở TaskController bằng TaskPolicy, quy tắc nghiệp vụ ở TaskService. */
class TaskRequest extends FormRequest
{
    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'], // UC04 3a
            'description' => ['sometimes', 'nullable', 'string', 'max:65535'],
            'project_id' => ['sometimes', 'nullable', 'integer'],
            'parent_id' => [$creating ? 'nullable' : 'prohibited', 'integer'],
            'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
            'is_milestone' => ['sometimes', 'boolean'],
            // '' | YYYY-MM-DD | YYYY-MM-DDTHH:MM theo múi giờ người dùng
            'due' => ['sometimes', 'nullable', 'regex:/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', 'date'],
            // '' | YYYY-MM-DD | YYYY-MM-DDTHH:MM (giờ bắt đầu, Đợt 9) theo múi giờ người dùng
            'start_date' => ['sometimes', 'nullable', 'regex:/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/', 'date'],
            'repeat' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:'.\App\Services\TaskService::REPEAT_RULE],
            'estimate' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:1440'], // phút
            'planned' => ['sometimes', 'nullable', 'date_format:Y-m-d'], // ngày định làm, luật ở TaskService::setPlanned
            'field_values' => ['sometimes', 'array'],
            // BR22: thứ tự trong dự án, trong My tasks
            'position' => ['sometimes', 'numeric'],
            'my_position' => ['sometimes', 'numeric'],
        ];
    }
}
