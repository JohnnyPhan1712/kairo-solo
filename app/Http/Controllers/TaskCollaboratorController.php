<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CollaboratorService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Collaborator của việc (2026-12-01, như Asana; BR02.05): thêm, bỏ người khác cần quyền bình luận; tự Join task, Leave task chỉ
 * cần xem được việc. Trả batch_id cho toast Undo.
 */
class TaskCollaboratorController extends Controller
{
    public function __construct(private CollaboratorService $collaborators, private AuditService $audit) {}

    public function store(Request $request, Task $task)
    {
        $id = (int) $request->validate(['user_id' => ['required', 'integer']])['user_id'];
        $this->authorize('collaborate', [$task, $id]); // trước khi tìm người: không dò được id nào tồn tại
        $person = User::find($id) ?? throw ValidationException::withMessages(['user_id' => 'Only members of this project can be collaborators.']);
        $batch = $this->audit->batch(fn () => $this->collaborators->add($task, $person));

        return response()->json(['batch_id' => $batch, 'collaborators' => $this->ids($task)], 201);
    }

    public function destroy(Task $task, int $user)
    {
        $this->authorize('collaborate', [$task, $user]);
        $batch = $this->audit->batch(fn () => $this->collaborators->remove($task, $user));

        return response()->json(['batch_id' => $batch, 'collaborators' => $this->ids($task)]);
    }

    private function ids(Task $task): array
    {
        return $task->collaborators()->pluck('users.id')->all();
    }
}
