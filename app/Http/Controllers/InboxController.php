<?php

namespace App\Http\Controllers;

use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC10). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    public function index(Request $request, TaskService $tasks)
    {
        $data = $request->validate(['source' => ['nullable', 'string', 'max:20'], 'sort' => ['nullable', 'in:newest,oldest,due']]);
        $user = $request->user();
        $items = $tasks->inbox($user, $data['source'] ?? null, $data['sort'] ?? 'newest')
            ->map(fn ($task) => $tasks->present($task, $user))->all();

        return $request->wantsJson() ? response()->json($items) : view('tasks.inbox', [
            'items' => $items,
            'sources' => $user->calendarSources()->get(['id', 'name', 'color'])->keyBy('id'),
            // UC10 3a: chỉ dự án mình Biên tập trở lên, chưa lưu trữ
            'projects' => $user->projects()->whereNull('archived_at')
                ->wherePivotIn('role', ['owner', 'editor'])->orderBy('name')->get(['projects.id', 'projects.name']),
        ]);
    }
}
