<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Field;
use App\Models\Message;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use App\Support\Embed;
use App\Support\People;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Module My tasks (UC04.01). Dựng window.taskState theo đúng dạng store "tasks" (resources/js/tasks/store.js)
 * mà shared/task-view đọc; resources/js/modules/organize.js đổi việc (dạng TaskPresenter::present)
 * sang dạng store và đồng bộ thay đổi về máy chủ. Người được nhận diện bằng nhãn duy nhất trong trang (people: id → nhãn).
 */
class MyTasksService
{
    // Biểu tượng tab theo kiểu view (giống VIEW_TYPES trong resources/js/tasks/helpers.js)
    const ICONS = ['list' => 'list', 'board' => 'columns-3', 'timeline' => 'chart-gantt', 'calendar' => 'calendar', 'page' => 'file-text',
        'documents' => 'paperclip', 'dashboard' => 'layout-dashboard', 'messages' => 'message-square', 'embed' => 'globe', 'meetings' => 'video', 'timesheets' => 'clock', 'overview' => 'info', 'workload' => 'gauge'];

    /** P1 (2026-11-19): số việc đã xong mỗi lần nạp; trang đầu nằm trong state, trang sau qua GET /tasks/done. */
    const DONE_PAGE = 50;

    public function __construct(private TaskPresenter $presenter, private CommentService $comments, private DocumentService $docs) {}

    /**
     * Một trang việc đã xong của My tasks ($project null: việc tôi phụ trách) hoặc của dự án (việc cấp trên), mới xong trước;
     * $before = ['at' => lúc xong, 'id' => id] của việc cuối trang trước. Việc chưa có completed_at xếp cuối.
     * Trả [ids, con trỏ của việc cuối hoặc null khi đã hết].
     */
    public function donePage(User $user, ?Project $project, ?array $before = null): array
    {
        $at = "COALESCE(completed_at, '1970-01-01 00:00:00')";
        $rows = ($project ? $project->tasks()->whereNull('parent_id') : Task::where('assignee_id', $user->id))->where('status', Task::DONE)
            ->when($before, fn ($q) => $q->whereRaw("($at, id) < (?, ?)", [Carbon::parse($before['at'])->utc()->format('Y-m-d H:i:s'), (int) $before['id']]))
            ->orderByRaw("$at DESC")->orderByDesc('id')->limit(self::DONE_PAGE + 1)->get(['id', 'completed_at']);
        $page = $rows->take(self::DONE_PAGE);
        $last = $page->last();

        return [$page->pluck('id'), $rows->count() > self::DONE_PAGE
            ? ['at' => ($last->completed_at ?? Carbon::parse('1970-01-01', 'UTC'))->toIso8601String(), 'id' => $last->id] : null];
    }

    /** My tasks, hoặc trang của một dự án ($project: mọi việc cấp trên của dự án, FR10). */
    public function state(User $user, ?Project $project = null, bool $now = false): array
    {
        // FR09: việc tôi phụ trách ở mọi dự án và việc cá nhân (kể cả việc con, Đợt 5); kèm các việc chúng chờ
        // hoặc đang chặn (để tính "bị chặn"), việc con của chúng và việc cha (panel riêng, breadcrumb); My tasks chỉ hiện việc của tôi
        // $now (thanh Now ở trang khác, rà soát P1): chỉ việc chưa xong của khối giờ chưa hết, không kèm việc liên quan
        $blocks = $user->timeBlocks()->where(fn ($q) => $now ? $q->where('end_at', '>', now()) : $q->where('end_at', '>', now()->subDays(14))
            ->orWhereHas('task', fn ($t) => $t->where('status', Task::TODO)))->get();
        // P1 (2026-11-19): việc đã xong chỉ nạp trang đầu (donePage), trang sau tải khi cần
        [$done, $doneNext] = $now ? [collect(), null] : $this->donePage($user, $project);
        $mine = match (true) {
            $now => Task::whereIn('id', $blocks->pluck('task_id'))->where('status', '!=', Task::DONE)->pluck('id'),
            (bool) $project => $project->tasks()->whereNull('parent_id')->where('status', '!=', Task::DONE)->pluck('id')->merge($done),
            default => Task::where('assignee_id', $user->id)->where('status', '!=', Task::DONE)->pluck('id')->merge($done),
        };
        $linked = $now ? [] : DB::table('task_dependencies')->whereIn('task_id', $mine)->pluck('blocked_by_id')
            ->merge(DB::table('task_dependencies')->whereIn('blocked_by_id', $mine)->pluck('task_id'));
        $family = $now ? [] : Task::whereIn('parent_id', $mine)->pluck('id')
            ->merge(Task::whereIn('id', $mine)->whereNotNull('parent_id')->pluck('parent_id'));
        // dự án nạp đủ cột một lần cho cả lô: Policy cần archived_at, và không tra lại từng việc
        $tasks = Task::whereIn('id', $mine->merge($linked)->merge($family)->unique())->with('project')->withCount('comments')->get()
            ->filter(fn ($t) => $user->can('view', $t));

        $projectsQuery = $user->projects()->with(['users:id,name,email', 'attachments.creator:id,name']);
        if (! $now) {
            $projectsQuery->withCount([
                'tasks as work_total_count' => fn ($q) => $q->whereNull('parent_id')->where('is_milestone', false),
                'tasks as work_done_count' => fn ($q) => $q->whereNull('parent_id')->where('is_milestone', false)->where('status', Task::DONE),
            ]);
        }
        $projects = $projectsQuery->orderBy('name')->get();
        // P1: không nạp nội dung page (tải khi mở, GET /pages/{id}), chỉ đoạn trích cho thẻ Documents
        $pages = Page::where(fn ($q) => $q->where('user_id', $user->id)->orWhereIn('project_id', $projects->pluck('id')))
            ->whereDoesntHave('meeting')
            ->select(['id', 'user_id', 'project_id', 'title', 'icon', 'category', 'wide', 'creator_id', 'created_at', 'updated_at'])
            ->selectRaw('LEFT(content_text, ?) AS content_text', [DocumentService::EXCERPT])
            ->with(['creator:id,name', 'attachments.creator:id,name'])->orderBy('id')->get();
        $myFiles = $user->attachments()->with('creator:id,name')->orderBy('id')->get();
        $contrib = $project ? $this->contribution($project) : ['users' => collect(), 'updates' => [], 'comments' => []];
        $people = People::labels($projects->flatMap->users->merge($contrib['users'])->push($user));

        return [
            'me' => $people[$user->id],
            'meId' => $user->id,
            'now' => now()->toIso8601String(),
            'tz' => $user->timezone, // bộ chọn ngày tính "hôm nay" theo Profile
            'people' => $people,
            'tasks' => $this->presenter->presentMany($tasks, $user)->values(),
            'doneNext' => $doneNext, // P1: con trỏ trang việc đã xong kế tiếp, null là đã đủ
            'blocks' => $blocks
                ->map(fn ($b) => ['id' => (string) $b->id, 'task' => $b->task_id, 'start' => $b->start_at->toIso8601String(), 'end' => $b->end_at->toIso8601String()]),
            'projects' => $projects->map(fn ($p) => [
                'code' => (string) $p->id,
                'name' => $p->name,
                'route' => $p->route_color,
                'role' => $p->pivot->role,
                'shift' => $p->dependency_shift ?? 'none', // Đợt 16: dời theo phụ thuộc
                'workDays' => $p->work_days ?? 'all', // G3: đường găng chỉ đếm ngày làm việc khi 'business'
                'timeTracking' => $p->time_tracking, // BR07.01
                'columns' => $this->columnAccess($p, $user), // Đợt 20: Field access của Assignee, Due date
                'archived' => (bool) $p->archived_at,
                'status' => $p->status,
                'due' => $p->due_date?->toDateString(),
                'tasksDone' => (int) ($p->work_done_count ?? 0),
                'tasksTotal' => (int) ($p->work_total_count ?? 0),
                'members' => $p->users->map(fn ($u) => $people[$u->id])->values(),
                'readers' => $p->users->whereNotIn('pivot.role', ProjectMember::WORKERS)->map(fn ($u) => $people[$u->id])->values(), // không giao việc được
                'former' => $p->id === $project?->id ? $contrib['users']->map(fn ($u) => $people[$u->id])->values()->all() : [],
                'counts' => $p->id === $project?->id ? (object) $p->users->merge($contrib['users'])->mapWithKeys(fn ($u) => [
                    $people[$u->id] => [(int) ($contrib['updates'][$u->id] ?? 0), (int) ($contrib['comments'][$u->id] ?? 0)],
                ])->all() : (object) [],
                'files' => $p->attachments->map(fn ($a) => $this->docs->presentAttachment($a, $user))->values(),
                'docCategories' => $p->doc_categories ?? [], // Đợt 19
            ]),
            'fields' => Field::where('user_id', $user->id)->orWhereIn('project_id', $projects->pluck('id'))->orderBy('position')->get()
                ->map(fn ($f) => $this->field($f, $user)),
            // 2026-11-05: mẫu thuộc tính tự lưu (thay thư viện cố định Course, Task type, Labels của FR16)
            'library' => $user->fieldTemplates()->orderBy('name')->get()->map(TemplateService::libraryItem(...))->values(),
            'pages' => $pages->map(fn ($p) => $this->docs->presentPage($p, $user, full: false))->values(),
            'messages' => $project ? $this->comments->messages($project) : [],
            'overview' => $project ? app(StatusUpdateService::class)->overview($project, $user) : null, // BR03.06
            'docCategories' => $user->doc_categories ?? [], // Đợt 19: Category của Documents ở My tasks
            'myFiles' => $myFiles->map(fn ($a) => $this->docs->presentAttachment($a, $user))->values(),
            'history' => (object) [],
            'views' => $project
                ? [(string) $project->id => $this->tabs($project->views()->orderBy('position')->get())]
                : ['my' => $this->tabs($user->views()->orderBy('position')->get())],
        ];
    }

    /** Đợt 20: Field access của cột có sẵn, dạng giống field (access, editors, locked với người xem). */
    public function columnAccess(Project $p, User $viewer): array
    {
        return collect(Project::LOCKABLE)->mapWithKeys(fn ($k) => [$k => [
            'access' => $p->column_access[$k]['access'] ?? 'all',
            'editors' => array_map('strval', $p->column_access[$k]['editors'] ?? []),
            'locked' => ($p->column_access[$k]['access'] ?? 'all') !== 'all' && $p->isEditableBy($viewer) && ! $p->columnEditableBy($viewer, $k),
        ]])->all();
    }

    /** Nhãn hiển thị của mỗi người, không trùng trong trang: trùng tên thì thêm email. */
    /**
     * Now bar (FR30) ở trang không có panel riêng (Inbox, Projects, Settings): dữ liệu My tasks chỉ giữ khối giờ chưa hết
     * và việc của chúng, để thanh hiện và bấm mở panel tại chỗ. Không có khối nào: null, trang khỏi gửi gì.
     */
    public function nowState(User $user): ?array
    {
        // Đợt 26: luôn trả (kể cả không có khối nào) để trang nào cũng có panel việc: mở việc từ ngăn Schedule ngay tại chỗ
        return $this->state($user, null, true);
    }

    /** $viewer: người xem, để biết field có bị khóa với họ không (Field access, Đợt 20). */
    public function field(Field $f, ?User $viewer = null): array
    {
        return [
            'id' => (string) $f->id, // chuỗi: khóa trong field_values và trong cấu hình cột của tab đều là chuỗi
            'scope' => $f->project_id ? (string) $f->project_id : 'my',
            'system' => $f->system_key ?? '',
            // field đã có ở nơi này thì mẫu cùng tên không hiện lại trong Saved fields (UC04.04); nhận ra theo tên
            'lib' => mb_strtolower($f->name),
            'name' => $f->name,
            'type' => $f->type,
            'options' => array_map(fn ($o) => array_merge($o, ['color' => $o['color'] ?? 3]), $f->options ?? []),
            'format' => $f->format,
            'version' => $f->version(), // Rà soát L3: gửi kèm khi sửa một section
            // Đợt 20: mức quyền, người được chọn (id) và field có khóa với người xem không (Chỉ xem đã bị chặn ở chỗ khác)
            'access' => $f->edit_access ?? 'all',
            'editors' => array_map('strval', $f->editor_ids ?? []),
            'locked' => $viewer && $f->project_id && $f->system_key !== Field::SECTION && ($f->edit_access ?? 'all') !== 'all' && $f->project?->isEditableBy($viewer) && ! $f->editableBy($viewer),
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
            // Đợt 19: link nhúng tính lại mỗi lần từ link gốc, không lưu
            'config' => array_diff_key($v->config ?? [], ['key' => 1]) + ($v->type === 'embed' ? ['src' => Embed::src($v->config['url'] ?? null)] : []) ?: (object) [],
        ])->values();

        return ['tabs' => $tabs, 'def' => $tabs[$views->search(fn ($v) => $v->is_default) ?: 0]['id'] ?? null, 'version' => self::version($views)];
    }

    /** Rà soát L3 (Đợt 18): mã phiên bản của danh sách tab (bảng views không có updated_at); trình duyệt gửi lại, lệch thì 409. */
    public static function version($views): string
    {
        return substr(md5(json_encode($views->map(fn (View $v) => [$v->id, $v->name, $v->type, $v->config, $v->position, $v->is_default]))), 0, 12);
    }

    /** BR08.02: số lần cập nhật (việc, page), số bình luận/message/trả lời còn hiện và người đã rời dự án (Former member). */
    public function contribution(Project $project): array
    {
        $updates = AuditLog::where('project_id', $project->id)
            ->whereIn('auditable_type', ['task', 'page'])
            ->whereNotNull('user_id')
            ->selectRaw('user_id, count(*) as c')
            ->groupBy('user_id')
            ->pluck('c', 'user_id')
            ->all();

        $comments = Comment::where(fn ($q) => $q
            ->whereHas('task', fn ($t) => $t->where('project_id', $project->id))
            ->orWhereHas('message', fn ($m) => $m->where('project_id', $project->id))
        )->selectRaw('author_id, count(*) as c')->groupBy('author_id')->pluck('c', 'author_id')->all();

        foreach (Message::where('project_id', $project->id)->selectRaw('author_id, count(*) as c')->groupBy('author_id')->pluck('c', 'author_id') as $uid => $c) {
            $comments[$uid] = ($comments[$uid] ?? 0) + $c;
        }

        $removed = AuditLog::where('project_id', $project->id)
            ->where('auditable_type', 'project_member')
            ->where('action', 'deleted')
            ->get()
            ->map(fn ($l) => $l->old_values['user_id'] ?? null)
            ->filter()
            ->all();

        $currentIds = $project->users()->pluck('users.id')->all();
        $formerIds = array_values(array_diff(
            array_unique(array_merge($removed, array_keys($updates), array_keys($comments))),
            $currentIds
        ));

        return [
            'users' => $formerIds ? User::whereIn('id', $formerIds)->orderBy('name')->get(['id', 'name', 'email']) : collect(),
            'updates' => $updates,
            'comments' => $comments,
        ];
    }

    /** UC08.02, BR08.02: bảng Contribution đầy đủ của dự án (dùng cho trang in Evidence, xuất CSV và JSON Dashboard). */
    public function contributionTable(Project $project): array
    {
        $members = $project->users()->orderBy('name')->get(['users.id', 'users.name', 'users.email']);
        $contrib = $this->contribution($project);
        $people = People::labels($members->merge($contrib['users']));

        $work = $project->tasks()->where('is_milestone', false)->get(); // BR08.02: kể cả việc con, tính cho người phụ trách của chính nó
        $ptsField = $project->fields()->where('system_key', Field::POINTS)->first();
        $pts = fn (Task $t) => $ptsField ? max(0, (int) ($t->field_values[$ptsField->id] ?? 0)) : 0;
        $usesPoints = $work->contains(fn ($t) => $pts($t) > 0);
        $whole = $usesPoints ? $work->sum($pts) : $work->count();

        $makeRow = function (?User $u, $list, bool $former = false) use ($people, $contrib, $pts, $usesPoints, $whole) {
            $done = $list->where('status', Task::DONE);
            $points = $list->sum($pts);

            return [
                'name' => $u ? $people[$u->id] : '',
                'former' => $former,
                'assigned' => $list->count(),
                'done' => $done->count(),
                'points' => $done->sum($pts),
                'total_points' => $points,
                'share' => $whole ? (int) round((($usesPoints ? $points : $list->count()) / $whole) * 100) : 0,
                'updates' => $u ? (int) ($contrib['updates'][$u->id] ?? 0) : 0,
                'comments' => $u ? (int) ($contrib['comments'][$u->id] ?? 0) : 0,
                'task_ids' => $list->pluck('id')->values()->all(),
            ];
        };

        $rows = $members->map(fn ($u) => $makeRow($u, $work->where('assignee_id', $u->id), false))
            ->concat($contrib['users']->map(fn ($u) => $makeRow($u, $work->where('assignee_id', $u->id), true)))
            ->values();

        $unassigned = $work->whereNull('assignee_id');
        if ($unassigned->isNotEmpty()) {
            $rows->push($makeRow(null, $unassigned, false));
        }

        return [
            'points' => $usesPoints,
            'rows' => $rows->all(),
            'total' => [
                'name' => 'Total',
                'former' => false,
                'assigned' => $work->count(),
                'done' => $work->where('status', Task::DONE)->count(),
                'points' => $work->where('status', Task::DONE)->sum($pts),
                'total_points' => $work->sum($pts),
                'share' => $work->isNotEmpty() ? 100 : 0,
                'updates' => $rows->sum('updates'),
                'comments' => $rows->sum('comments'),
                'task_ids' => $work->pluck('id')->values()->all(),
            ],
        ];
    }

    /** UC08.01, BR08.01: số liệu Dashboard của My tasks hoặc của dự án (JSON), mỗi số kèm danh sách id việc đứng sau nó. */
    public function dashboard(User $user, ?Project $project = null): array
    {
        $now = now();
        $today = $now->copy()->timezone($user->timezone)->toDateString();
        $in7d = $now->copy()->timezone($user->timezone)->addDays(7)->toDateString();
        $from6d = $now->copy()->timezone($user->timezone)->subDays(6)->toDateString();
        $dueDate = fn (Task $t) => $t->due_at?->copy()->timezone($user->timezone)->toDateString();
        $isOverdue = fn (Task $t) => $t->status !== Task::DONE && $t->due_at && $t->due_at->lt($now);

        if ($project) {
            $work = $project->tasks()->whereNull('parent_id')->where('is_milestone', false)->get();
            $open = $work->where('status', '!=', Task::DONE);

            return [
                'cards' => [
                    'completed' => $work->where('status', Task::DONE)->pluck('id')->values()->all(),
                    'incomplete' => $open->pluck('id')->values()->all(),
                    'overdue' => $open->filter($isOverdue)->pluck('id')->values()->all(),
                    'total' => $work->pluck('id')->values()->all(),
                ],
                'contribution' => $this->contributionTable($project),
            ];
        }

        $work = Task::where('assignee_id', $user->id)
            ->where('is_milestone', false)
            ->with(['timeBlocks', 'project:id,archived_at'])
            ->get();
        $open = $work->filter(fn (Task $t) => $t->status !== Task::DONE && ! $t->project?->archived_at); // BR08.01: dự án lưu trữ chỉ đọc
        $missed = $open->filter(function (Task $t) use ($user, $now) {
            $blocks = $t->timeBlocks->where('user_id', $user->id);

            return $blocks->isNotEmpty() && $blocks->every(fn ($b) => $b->end_at->lte($now));
        });

        $projects = $user->projects()
            ->whereNull('projects.archived_at')
            ->withCount([
                'tasks as work_total_count' => fn ($q) => $q->whereNull('parent_id')->where('is_milestone', false),
                'tasks as work_done_count' => fn ($q) => $q->whereNull('parent_id')->where('is_milestone', false)->where('status', Task::DONE),
            ])
            ->get()
            ->map(function (Project $p) {
                $done = (int) $p->work_done_count;
                $total = (int) $p->work_total_count;

                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'status' => $p->status,
                    'due_date' => $p->due_date?->toDateString(),
                    'done' => $done,
                    'total' => $total,
                    'pct' => $total ? (int) round(($done / $total) * 100) : 0,
                ];
            })
            ->sort(fn (array $a, array $b) => ($a['due_date'] ?? '9999-99-99') <=> ($b['due_date'] ?? '9999-99-99')
                ?: strcmp(mb_strtolower($a['name']), mb_strtolower($b['name'])))
            ->values()
            ->all();

        return [
            'cards' => [
                'overdue' => $open->filter($isOverdue)->pluck('id')->values()->all(),
                'due_soon' => $open->filter(fn (Task $t) => $t->due_at && ! $isOverdue($t) && $dueDate($t) >= $today && $dueDate($t) <= $in7d)->pluck('id')->values()->all(),
                'missed_blocks' => $missed->pluck('id')->values()->all(),
                'completed_7d' => $work->filter(fn (Task $t) => $t->status === Task::DONE && $t->completed_at && $t->completed_at->copy()->timezone($user->timezone)->toDateString() >= $from6d)->pluck('id')->values()->all(),
            ],
            'projects' => $projects,
        ];
    }
}
