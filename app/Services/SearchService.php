<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Message;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * BR04.05, trang kết quả tìm kiếm (2026-11-30, như trang "search results" của Asana): tab Tasks, Messages, Projects, Pages kèm số;
 * việc khớp tiêu đề, mô tả hoặc bình luận; message khớp tiêu đề, nội dung hoặc phản hồi; page khớp tiêu đề, nội dung hoặc bình luận.
 * Quyền như khi mở: việc theo Task::visibleTo, message theo dự án, page theo PagePolicy::view (kể cả chia sẻ bằng link gắn ở
 * việc, dự án mình thấy). Bộ lọc (Located, Assignee, Status, Due date) chỉ áp cho Tasks, như Asana.
 */
class SearchService
{
    const TYPES = ['tasks', 'messages', 'projects', 'pages'];

    const LIMIT = 100; // shortcut: mỗi tab tối đa 100 dòng, không phân trang; thêm "Load more" khi người dùng cần

    public function results(User $user, array $in): array
    {
        $q = trim($in['q'] ?? '');
        $like = '%'.addcslashes($q, '\\%_').'%'; // thoát \ % _ để chúng khớp đúng ký tự
        $titleOnly = (bool) ($in['title_only'] ?? false);
        $projects = $user->projects()->pluck('projects.id');
        $queries = [
            'tasks' => $this->tasks($user, $in, $like, $titleOnly),
            'messages' => Message::whereIn('project_id', $projects)->where(fn ($w) => $this->text($w, $like, $titleOnly)),
            'projects' => $user->projects()->where('projects.name', 'like', $like),
            'pages' => Page::where(fn ($w) => $w->whereIn('project_id', $projects)
                ->orWhere(fn ($m) => $m->whereNull('project_id')->where('user_id', $user->id))
                ->orWhereIn('id', $this->sharedPages($user, $projects)))
                ->where(fn ($w) => $w->where('title', 'like', $like)->when(! $titleOnly, fn ($o) => $o->orWhere('content_text', 'like', $like)
                    ->orWhereHas('comments', fn ($c) => $c->where('body_text', 'like', $like)))),
        ];
        $type = $in['type'] ?? 'tasks';

        return [
            'counts' => array_map(fn ($b) => $b->count(), $queries),
            'rows' => $this->rows($type, $queries[$type], $user, $like, $in['sort'] ?? 'relevance'),
            'limit' => self::LIMIT,
        ];
    }

    /** Tiêu đề, nội dung chữ thuần hoặc bình luận (phản hồi) khớp; Title only thì chỉ tiêu đề. */
    private function text(Builder $w, string $like, bool $titleOnly, string $body = 'body_text'): void
    {
        $w->where('title', 'like', $like)->when(! $titleOnly, fn ($o) => $o->orWhere($body, 'like', $like)
            ->orWhereHas('comments', fn ($c) => $c->where('body_text', 'like', $like)));
    }

    private function tasks(User $user, array $in, string $like, bool $titleOnly): Builder
    {
        $tz = $user->timezone;
        $place = $in['project'] ?? null;
        $who = $in['assignee'] ?? null;
        $follower = $in['collaborator'] ?? null; // 2026-12-01, như Asana: lọc Collaborators

        return Task::visibleTo($user)->where(fn ($w) => $this->text($w, $like, $titleOnly, 'description_text'))
            ->when($place, fn ($w) => $place === 'my' ? $w->whereNull('project_id') : $w->where('project_id', (int) $place))
            ->when($who, fn ($w) => $who === 'none' ? $w->whereNull('assignee_id') : $w->where('assignee_id', $who === 'me' ? $user->id : (int) $who))
            ->when($follower, fn ($w) => $w->whereHas('collaborators', fn ($c) => $c->whereKey($follower === 'me' ? $user->id : (int) $follower)))
            ->when(($in['status'] ?? 'all') !== 'all', fn ($w) => $w->where('status', $in['status'] === 'done' ? '=' : '!=', Task::DONE))
            ->when($this->dueRange($in, $tz), fn ($w, $r) => $r === 'none' ? $w->whereNull('due_at') : $w->whereBetween('due_at', $r));
    }

    /** Ngày hạn theo múi giờ người dùng ra khoảng UTC [đầu ngày đầu, cuối ngày cuối]; 'none' là việc không có hạn. */
    private function dueRange(array $in, string $tz): array|string|null
    {
        $today = Carbon::today($tz);
        [$a, $b] = match ($in['due'] ?? 'any') {
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'today' => [$today, $today],
            'tomorrow' => [$today->copy()->addDay(), $today->copy()->addDay()],
            'last7' => [$today->copy()->subDays(7), $today],
            'next7' => [$today, $today->copy()->addDays(7)],
            'range' => [isset($in['from']) ? Carbon::parse($in['from'], $tz) : null, isset($in['to']) ? Carbon::parse($in['to'], $tz) : null],
            'none' => ['none', null],
            default => [null, null],
        };
        if ($a === 'none') {
            return 'none';
        }
        if (! $a && ! $b) {
            return null;
        }

        return [($a ?? Carbon::parse('2000-01-01', $tz))->copy()->startOfDay()->utc(), ($b ?? Carbon::parse('2100-01-01', $tz))->copy()->endOfDay()->utc()];
    }

    /** Id của page được chia sẻ bằng link gắn ở việc mình thấy hoặc dự án mình là thành viên (như PagePolicy::view). */
    private function sharedPages(User $user, Collection $projects): array
    {
        return Attachment::where('kind', 'link')->where('url', 'like', '/pages/%/view')
            ->where(fn ($w) => $w->where(fn ($t) => $t->where('attachable_type', 'task')->whereIn('attachable_id', Task::visibleTo($user)->select('id')))
                ->orWhere(fn ($p) => $p->where('attachable_type', 'project')->whereIn('attachable_id', $projects)))
            ->distinct()->pluck('url')->map(fn ($u) => preg_match('#^/pages/(\d+)/view$#', $u, $m) ? (int) $m[1] : null)->filter()->values()->all();
    }

    private function rows(string $type, $query, User $user, string $like, string $sort): array
    {
        $title = $type === 'projects' ? 'projects.name' : 'title';
        $query->orderByRaw("$title LIKE ? DESC", [$like]); // khớp tiêu đề trước, như Sort: Relevance
        if ($type === 'tasks') {
            match ($sort) {
                'due' => $query->reorder()->orderByRaw('due_at IS NULL')->orderBy('due_at'),
                'modified' => $query->reorder()->latest('updated_at'),
                'created' => $query->reorder()->latest('id'),
                default => $query->orderByRaw("status = 'done'")->latest('id'),
            };

            return $query->with('project:id,name,archived_at,color', 'parent:id,title', 'assignee:id,name')->limit(self::LIMIT)->get()
                ->map(fn (Task $t) => self::taskRow($t, $user))->all();
        }

        return match ($type) {
            'messages' => $query->with('project:id,name,color', 'author:id,name')->latest('last_activity_at')->limit(self::LIMIT)->get()
                ->map(fn (Message $m) => ['id' => $m->id, 'title' => $m->title ?: 'Untitled message', 'author' => $m->author?->name, 'place' => $m->project?->name,
                    'route' => $m->project?->route_color, 'at' => $m->last_activity_at?->toIso8601String(), 'url' => "/projects/{$m->project_id}?view=messages&message={$m->id}"])->all(),
            'projects' => $query->orderByRaw('projects.archived_at IS NOT NULL')->orderBy('projects.name')->limit(self::LIMIT)
                ->get(['projects.id', 'projects.name', 'projects.archived_at', 'projects.color'])
                ->map(fn (Project $p) => ['id' => $p->id, 'title' => $p->name, 'archived' => (bool) $p->archived_at, 'route' => $p->route_color, 'url' => route('projects.show', $p)])->all(),
            default => $query->with('project:id,name,color', 'meeting:id,page_id')->latest('updated_at')->limit(self::LIMIT)->get()
                ->map(fn (Page $p) => ['id' => $p->id, 'title' => $p->title ?: 'Untitled page', 'place' => $p->meeting ? 'Meeting' : ($p->project_id ? (string) $p->project?->name : 'My tasks'),
                    'route' => $p->project?->route_color, 'at' => $p->updated_at?->toIso8601String(), 'url' => $p->meeting ? '/meetings/'.$p->meeting->getKey() : DocumentService::pageLink($p)])->all(),
        };
    }

    /** Một dòng việc cho ô tìm kiếm và trang kết quả; việc con mở panel của việc cha. */
    public static function taskRow(Task $t, User $user): array
    {
        $top = ['task' => $t->parent_id ?? $t->id];

        return [
            'id' => $t->id,
            'title' => $t->title,
            'place' => $t->project_id ? (string) $t->project?->name : 'My tasks',
            'project' => $t->project_id, // ô chọn việc cha (2026-11-19) so nơi của hai việc
            'milestone' => (bool) $t->is_milestone,
            'parent' => $t->parent?->title,
            'done' => $t->status === Task::DONE,
            'archived' => (bool) $t->project?->archived_at,
            'assignee' => $t->assignee?->name,
            'due' => TaskDates::formatDue($t->due_at, $user->timezone) ?: null,
            'route' => $t->project ? $t->project->route_color : null,
            'url' => $t->project_id ? route('projects.show', ['project' => $t->project_id] + $top) : route('my-tasks', $top),
        ];
    }
}
