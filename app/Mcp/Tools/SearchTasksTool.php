<?php

namespace App\Mcp\Tools;

use App\Models\Field;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search_tasks')]
#[Description('Search tasks (and subtasks) the user can see by words in the title and/or filters: project, assignee, due date range, overdue, a field value (the section is a field), completed since. Give at least one of them. Dates are "YYYY-MM-DD" in the user\'s timezone, inclusive.')]
#[IsReadOnly]
class SearchTasksTool extends KairoTool
{
    const FILTERS = ['query', 'project_id', 'assigned_to_me', 'assignee_id', 'due_before', 'due_after', 'overdue', 'field', 'completed_since'];

    const SORTS = ['created' => 'created_at', 'completed' => 'completed_at', 'updated' => 'updated_at'];

    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate([
            'query' => 'nullable|string|max:100', 'project_id' => 'nullable|integer',
            'assigned_to_me' => 'nullable|boolean', 'assignee_id' => 'nullable|integer',
            'due_before' => 'nullable|date_format:Y-m-d', 'due_after' => 'nullable|date_format:Y-m-d', 'overdue' => 'nullable|boolean',
            'field' => 'nullable|array', 'field.id' => 'required_with:field|integer', 'field.value' => 'required_with:field',
            'completed_since' => 'nullable|date_format:Y-m-d',
            'include_completed' => 'nullable|boolean', 'sort' => 'nullable|in:due,'.implode(',', array_keys(self::SORTS)),
        ]);
        $words = trim($in['query'] ?? '');
        // Cờ false, chuỗi rỗng không tính là bộ lọc: không có bộ lọc thì trả mọi việc, không còn là tìm kiếm
        if ($words === '' && ! array_filter(array_diff_key(array_intersect_key($in, array_flip(self::FILTERS)), ['query' => 0]), fn ($v) => $v !== false && $v !== null && $v !== '')) {
            throw ValidationException::withMessages(['query' => 'Give a query or at least one filter.']);
        }
        $day = fn (string $date, int $plus = 0) => Carbon::parse($date, $user->timezone)->addDays($plus)->startOfDay()->utc(); // 00:00 giờ địa phương
        $done = ($in['include_completed'] ?? false) || isset($in['completed_since']) || ($in['sort'] ?? null) === 'completed';

        $query = Task::visibleTo($user)
            ->when($words !== '', fn ($q) => $q->where('title', 'like', '%'.addcslashes($words, '\\%_').'%')) // thoát \ % _ như SearchController
            ->when($in['project_id'] ?? null, fn ($q, $id) => $q->where('project_id', $id))
            ->when($in['assigned_to_me'] ?? false, fn ($q) => $q->where('assignee_id', $user->id))
            ->when($in['assignee_id'] ?? null, fn ($q, $id) => $q->where('assignee_id', $id))
            ->when($in['due_after'] ?? null, fn ($q, $d) => $q->where('due_at', '>=', $day($d)))
            ->when($in['due_before'] ?? null, fn ($q, $d) => $q->where('due_at', '<', $day($d, 1)))
            ->when($in['overdue'] ?? false, fn ($q) => $q->where('due_at', '<', now())->where('status', Task::TODO))
            ->when($in['completed_since'] ?? null, fn ($q, $d) => $q->where('completed_at', '>=', $day($d)))
            ->when(! $done, fn ($q) => $q->where('status', Task::TODO));
        if (isset($in['field'])) {
            $this->whereField($query, $in['field'], $user);
        }

        return Response::structured($this->briefTasks($query, $this->limit($request, 20), $user, self::SORTS[$in['sort'] ?? ''] ?? null));
    }

    /** Field của dự án hoặc field cá nhân của chính mình; field cá nhân của người khác coi như không có (BR03.04). */
    private function whereField(Builder $query, array $filter, User $user): void
    {
        $field = Field::find($filter['id']);
        if (! $field || ($field->user_id ? $field->user_id !== $user->id : $user->cannot('view', $field->project))) {
            throw ValidationException::withMessages(['field' => 'Field not found.']);
        }
        $column = "field_values->{$field->id}";
        in_array($field->type, ['multi_select', 'people'], true)
            ? $query->whereJsonContains($column, is_scalar($filter['value']) ? (string) $filter['value'] : '')
            : $query->where($column, is_scalar($filter['value']) ? (string) $filter['value'] : '');
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words in the task title'),
            'project_id' => $schema->integer()->description('Only tasks of this project'),
            'assigned_to_me' => $schema->boolean()->description('Only tasks assigned to the user'),
            'assignee_id' => $schema->integer()->description('Only tasks assigned to this person'),
            'due_after' => $schema->string()->description('Due on or after "YYYY-MM-DD"'),
            'due_before' => $schema->string()->description('Due on or before "YYYY-MM-DD"'),
            'overdue' => $schema->boolean()->description('Only open tasks past their due time'),
            'field' => $schema->object([
                'id' => $schema->integer()->required(),
                'value' => $schema->string()->description('An option id for select fields (a multi_select matches when it contains it), a user id for people fields (same), or the exact number, text or date')->required(),
            ])->description('Only tasks whose field has this value; field ids come from get_project_tasks / get_my_tasks'),
            'completed_since' => $schema->string()->description('Only tasks completed on or after "YYYY-MM-DD" (includes completed tasks)'),
            'include_completed' => $schema->boolean()->description('Also return completed tasks (default false)'),
            'sort' => $schema->string()->enum(['due', 'created', 'completed', 'updated'])->description('due (default: open first, nearest due first) or newest first by created, completed or updated'),
            'limit' => self::limitSchema($schema)->description('Max items to return (1-100, default 20)'),
        ];
    }
}
