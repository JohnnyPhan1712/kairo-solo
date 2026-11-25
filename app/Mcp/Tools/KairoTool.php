<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use App\Models\User;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/** Nền của tool Kairo: người dùng của token OAuth và tìm bản ghi có kiểm Policy. */
abstract class KairoTool extends Tool
{
    protected function user(Request $request): User
    {
        return $request->user();
    }

    /** Không có và không đủ quyền trả cùng một lỗi để agent không dò được việc của người khác. */
    protected function findTask(int $id, User $user, string $ability = 'view'): Task
    {
        $task = Task::find($id);
        if (! $task || $user->cannot($ability, $task)) {
            throw ValidationException::withMessages(['task_id' => 'Task not found.']);
        }

        return $task;
    }
}
