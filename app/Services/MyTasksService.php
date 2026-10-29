<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use App\Support\MockData;
use Illuminate\Support\Facades\DB;

/**
 * Module My tasks (UC11). Dựng window.taskState theo đúng dạng store "tasks" của mockup (resources/js/tasks.js),
 * để trang thật dùng lại các view của mockup; resources/js/modules/organize.js đổi việc (dạng TaskService::present)
 * sang dạng store và đồng bộ thay đổi về máy chủ. Người được nhận diện bằng nhãn duy nhất trong trang (people: id → nhãn).
 */
class MyTasksService
{
    // Biểu tượng tab theo kiểu view (giống VIEW_TYPES của mockup)
    const ICONS = ['list' => 'list', 'board' => 'columns-3', 'timeline' => 'chart-gantt', 'calendar' => 'calendar', 'page' => 'file-text',
        'documents' => 'paperclip', 'dashboard' => 'layout-dashboard', 'messages' => 'message-square'];

    public function __construct(private TaskService $tasks, private CommentService $comments) {}

    /** My tasks, hoặc trang của một dự án ($project: mọi việc cấp trên của dự án, kể cả Pending, FR10). */
    public function state(User $user, ?Project $project = null): array
    {
        // FR09: việc cấp trên tôi phụ trách ở mọi dự án và việc cá nhân, trừ inbox; kèm các việc chúng chờ hoặc đang chặn
        // (để tính "bị chặn"; My tasks chỉ hiện việc của tôi)
        $mine = $project
            ? $project->tasks()->whereNull('parent_id')->pluck('id')
            : Task::where('assignee_id', $user->id)->whereNull('parent_id')->where('status', '!=', Task::INBOX)->pluck('id');
        $linked = DB::table('task_dependencies')->whereIn('task_id', $mine)->pluck('blocked_by_id')
            ->merge(DB::table('task_dependencies')->whereIn('blocked_by_id', $mine)->pluck('task_id'));
        $tasks = Task::whereIn('id', $mine->merge($linked)->unique())->get()
            ->filter(fn ($t) => $user->can('view', $t))
            ->load(['project:id,name', 'assignee:id,name', 'creator:id,name', 'calendarEvent.source:id,name',
                'subtasks.assignee:id,name', 'blockedBy:id,title,status,due_at', 'blocking:id,title,status']);

        $projects = $user->projects()->with('users:id,name,email')->orderBy('name')->get();
        $people = $this->labels($projects->flatMap->users->push($user));

        return [
            'me' => $people[$user->id],
            'now' => now()->toIso8601String(),
            'people' => $people,
            'tasks' => $tasks->map(fn ($t) => $this->tasks->present($t, $user))->values(),
            'blocks' => $user->timeBlocks()->where('end_at', '>', now()->subDays(14))->get()
                ->map(fn ($b) => ['task' => $b->task_id, 'start' => $b->start_at->toIso8601String(), 'end' => $b->end_at->toIso8601String()]),
            'projects' => $projects->map(fn ($p) => [
                'code' => (string) $p->id,
                'name' => $p->name,
                'route' => (int) ($p->color ?: $p->id % 6 + 1), // bảng màu 1–6 của giao diện
                'role' => $p->pivot->role,
                'archived' => (bool) $p->archived_at,
                'members' => $p->users->map(fn ($u) => $people[$u->id])->values(),
                'former' => [],
                'counts' => (object) [],
                'files' => [],
            ]),
            'fields' => Field::where('user_id', $user->id)->orWhereIn('project_id', $projects->pluck('id'))->orderBy('position')->get()
                ->map(fn ($f) => $this->field($f)),
            'library' => MockData::fieldLibrary(), // FR16: thư viện field cố định (Course, Task type, Labels)
            'pages' => [],
            'messages' => $project ? $this->comments->messages($project) : [],
            'myFiles' => [],
            'history' => (object) [],
            'views' => $project
                ? [(string) $project->id => $this->tabs($project->views()->orderBy('position')->get())]
                : ['my' => $this->tabs($user->views()->orderBy('position')->get())],
        ];
    }

    /** Nhãn hiển thị của mỗi người, không trùng trong trang: trùng tên thì thêm email. */
    public function labels($users): array
    {
        $users = $users->unique('id');
        $dupes = $users->countBy('name')->filter(fn ($n) => $n > 1);

        return $users->mapWithKeys(fn ($u) => [$u->id => isset($dupes[$u->name]) ? "$u->name ($u->email)" : $u->name])->all();
    }

    public function field(Field $f): array
    {
        return [
            'id' => (string) $f->id, // chuỗi: khóa trong field_values và trong cấu hình cột của tab đều là chuỗi
            'scope' => $f->project_id ? (string) $f->project_id : 'my',
            'system' => $f->system_key ?? '',
            // field lấy từ thư viện không hiện lại trong thư viện (UC14); nhận ra theo tên
            'lib' => collect(MockData::fieldLibrary())->firstWhere('name', $f->name)['lib'] ?? '',
            'name' => $f->name,
            'type' => $f->type,
            'options' => array_map(fn ($o) => array_merge($o, ['color' => $o['color'] ?? 3]), $f->options ?? []),
        ];
    }

    /** Tab của một nơi; khóa của tab (do trình duyệt đặt) nằm trong config.key nên lưu lại không đổi khóa. */
    public function tabs($views): array
    {
        $tabs = $views->map(fn (View $v) => [
            'id' => $v->config['key'] ?? $v->type,
            'type' => $v->type,
            'name' => $v->name,
            'icon' => self::ICONS[$v->type] ?? 'list',
            'config' => array_diff_key($v->config ?? [], ['key' => 1]) ?: (object) [],
        ])->values();

        return ['tabs' => $tabs, 'def' => $tabs[$views->search(fn ($v) => $v->is_default) ?: 0]['id'] ?? null];
    }
}
