<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/** BR03.07: mục nổi bật của bài cập nhật trạng thái: ảnh chụp số liệu lúc thêm (máy chủ tự tính, không nhận số từ trình duyệt). */
class StatusHighlightService
{
    const LISTS = ['milestones', 'tasks'];

    const STATES = ['completed', 'overdue', 'upcoming'];

    const CHARTS = ['incomplete_assignee', 'completed_assignee', 'incomplete_section'];

    const WEEKS = [1, 2, 3, 4];

    // shortcut: mỗi mục kể tên 20 việc, biểu đồ 12 cột; nhiều hơn ghi "and n more" hoặc gộp Other
    const ITEMS = 20;

    const BARS = 12;

    /** Số mục nhiều nhất của một bài. */
    const MAX = 20;

    /**
     * Số việc của mỗi lựa chọn ở các thẻ Highlights: [milestones][completed][2] = 1.
     *
     * @return array<string, array<string, array<int, int>>>
     */
    public function counts(Project $project, User $viewer): array
    {
        $out = [];
        foreach (self::LISTS as $kind) {
            foreach (self::STATES as $state) {
                foreach (self::WEEKS as $weeks) {
                    $out[$kind][$state][$weeks] = $this->query($project, $viewer, $kind, $state, $weeks)->count();
                }
            }
        }

        return $out;
    }

    /** @param  array{kind: string, state?: string|null, weeks?: int|null}  $of */
    public function block(Project $project, User $viewer, array $of, ?string $key = null): array
    {
        $head = ['key' => $key ?? Str::random(8), 'kind' => $of['kind'], 'at' => now()->toIso8601String()];
        if (in_array($of['kind'], self::CHARTS, true)) {
            return $head + ['rows' => $this->chart($project, $of['kind'])];
        }
        $state = $of['state'] ?? 'completed';
        $weeks = (int) ($of['weeks'] ?? 2);
        $query = $this->query($project, $viewer, $of['kind'], $state, $weeks);
        $count = (clone $query)->count();
        $items = $query->orderBy($state === 'completed' ? 'completed_at' : 'due_at', $state === 'completed' ? 'desc' : 'asc')->orderBy('id')
            ->limit(self::ITEMS)->get(['id', 'title'])->map(fn (Task $t) => ['id' => $t->id, 'title' => $t->title])->all();

        return $head + ['state' => $state, 'weeks' => $weeks, 'items' => $items, 'more' => $count - count($items)];
    }

    /** @return Builder<Task> */
    private function query(Project $project, User $viewer, string $kind, string $state, int $weeks): Builder
    {
        $now = now($viewer->timezone);
        [$column, $from, $to] = match ($state) {
            'completed' => ['completed_at', $now->copy()->subWeeks($weeks), $now],
            'overdue' => ['due_at', $now->copy()->subWeeks($weeks), $now],
            default => ['due_at', $now, $now->copy()->addWeeks($weeks)],
        };

        return Task::query()->where('project_id', $project->id)->where('is_milestone', $kind === 'milestones')
            ->where('status', $state === 'completed' ? Task::DONE : Task::TODO)
            ->whereBetween($column, [$from->copy()->utc(), $to->copy()->utc()]);
    }

    /** @return list<array{label: string, n: int}> */
    private function chart(Project $project, string $kind): array
    {
        $tasks = Task::query()->where('project_id', $project->id)->where('is_milestone', false)
            ->where('status', $kind === 'completed_assignee' ? Task::DONE : Task::TODO);
        if ($kind === 'incomplete_section') {
            $section = Field::where('project_id', $project->id)->where('system_key', Field::SECTION)->first();
            $n = $tasks->whereNull('parent_id')->get(['id', 'field_values'])->countBy(fn (Task $t) => (string) ($t->field_values[$section?->id] ?? ''));
            $rows = collect($section->options ?? [])->map(fn ($o) => ['label' => (string) $o['name'], 'n' => (int) $n->get((string) $o['id'], 0)]);
        } else {
            $n = $tasks->toBase()->selectRaw('COALESCE(assignee_id, 0) AS who, COUNT(*) AS n')->groupBy('who')->pluck('n', 'who');
            $names = User::whereIn('id', $n->keys())->pluck('name', 'id');
            $rows = $n->map(fn ($v, $id) => ['label' => (string) ($names[$id] ?? 'Unassigned'), 'n' => (int) $v])->sortByDesc('n');
        }
        $rows = $rows->values();
        if ($rows->count() > self::BARS) {
            $rows = $rows->take(self::BARS - 1)->push(['label' => 'Other', 'n' => (int) $rows->skip(self::BARS - 1)->sum('n')]);
        }

        return $rows->all();
    }
}
