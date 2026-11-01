<?php

namespace App\Http\Controllers;

use App\Models\Task;
use Illuminate\Http\Request;

/** Ô tìm kiếm trên thanh trên: việc và dự án của người dùng, tìm theo tiêu đề/tên. */
class SearchController extends Controller
{
    const LIMIT = 8;

    public function __invoke(Request $request)
    {
        $q = trim($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? '');
        if (mb_strlen($q) < 2) {
            return response()->json(['tasks' => [], 'projects' => []]);
        }
        $like = '%'.addcslashes($q, '\\%_').'%'; // thoát \ % _ để chúng khớp đúng ký tự
        $user = $request->user();

        // Chỉ việc của dự án mình là thành viên (mọi vai trò) hoặc việc cá nhân của mình (BR05, BR10); xóa mềm tự bị loại
        $tasks = Task::where('title', 'like', $like)
            ->where(fn ($w) => $w
                ->whereHas('project.members', fn ($m) => $m->where('user_id', $user->id))
                ->orWhere(fn ($p) => $p->whereNull('project_id')
                    ->whereRaw('COALESCE(assignee_id, creator_id) = ?', [$user->id]))) // giống Task::auditOwnerId()
            ->with('project:id,name,archived_at', 'parent:id,title')
            ->orderByRaw("status = 'done'")->latest('id')->limit(self::LIMIT)->get()
            ->map(function (Task $t) use ($user) {
                // Việc inbox của mình mở Inbox; việc con mở panel của việc cha
                $inbox = $t->status === Task::INBOX && (! $t->project_id || $t->assignee_id === $user->id);
                $top = ['task' => $t->parent_id ?? $t->id];

                return [
                    'id' => $t->id,
                    'title' => $t->title,
                    'place' => $t->project?->name ?? ($inbox ? 'Inbox' : 'My tasks'),
                    'parent' => $t->parent?->title,
                    'done' => $t->status === Task::DONE,
                    'archived' => (bool) $t->project?->archived_at,
                    'url' => $inbox ? route('inbox') : ($t->project_id ? route('projects.show', ['project' => $t->project_id] + $top) : route('my-tasks', $top)),
                ];
            });

        $projects = $user->projects()->where('projects.name', 'like', $like)
            ->orderBy('projects.name')->limit(self::LIMIT)->get(['projects.id', 'projects.name', 'projects.archived_at'])
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'archived' => (bool) $p->archived_at, 'url' => route('projects.show', $p)]);

        return response()->json(['tasks' => $tasks, 'projects' => $projects]);
    }
}
