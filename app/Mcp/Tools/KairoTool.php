<?php

namespace App\Mcp\Tools;

use App\Http\Requests\TaskRequest;
use App\Models\Field;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Models\View;
use App\Services\AuditService;
use App\Services\PlannerService;
use App\Services\TaskPresenter;
use App\Services\ViewService;
use App\Support\TaskDates;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Tool;

/** Nền của tool Kairo: người dùng của token OAuth, tìm bản ghi có kiểm Policy, danh sách có giới hạn. */
abstract class KairoTool extends Tool
{
    const MAX = 100; // danh sách tối đa 100 mục, kèm cờ truncated

    protected function user(Request $request): User
    {
        return $request->user();
    }

    /** Không có và không đủ quyền trả cùng một lỗi để agent không dò được việc của người khác. */
    protected function findTask(int $id, User $user, string $ability = 'view'): Task
    {
        return $this->found(Task::find($id), $user, $ability, 'task_id', 'Task not found.');
    }

    protected function findProject(int $id, User $user, string $ability = 'view'): Project
    {
        return $this->found(Project::find($id), $user, $ability, 'project_id', 'Project not found.');
    }

    protected function findPage(int $id, User $user, string $ability = 'view'): Page
    {
        return $this->found(Page::find($id), $user, $ability, 'page_id', 'Page not found.');
    }

    /**
     * Chủ của đính kèm: một trong task_id, page_id, project_id, không có thì Documents của My tasks. $need 'update': quyền
     * như DocumentController (sửa việc, sửa page, Biên tập dự án).
     */
    protected function attachmentOwner(Request $request, User $user, string $need): Task|Page|Project|User
    {
        $in = array_filter($request->validate(['task_id' => 'nullable|integer|min:1', 'page_id' => 'nullable|integer|min:1', 'project_id' => 'nullable|integer|min:1']), fn ($v) => $v !== null);
        if (count($in) > 1) {
            throw ValidationException::withMessages(['task_id' => 'Give only one of task_id, page_id, project_id.']);
        }
        $owner = match (key($in)) {
            'task_id' => $this->findTask($in['task_id'], $user),
            'page_id' => $this->findPage($in['page_id'], $user),
            'project_id' => $this->findProject($in['project_id'], $user),
            default => $user,
        };
        if ($need === 'update' && ! $owner instanceof User && $user->cannot($owner instanceof Project ? 'edit' : 'update', $owner)) {
            throw ValidationException::withMessages([(string) key($in) => 'You cannot add to this '.strtolower(class_basename($owner)).'.']);
        }

        return $owner;
    }

    /** Khoảng ngày from..to (Y-m-d theo múi giờ người dùng, mặc định hôm nay và 7 ngày), tối đa $maxDays ngày. */
    protected function dayRange(Request $request, User $user, int $maxDays): array
    {
        $in = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $from = $in['from'] ?? now($user->timezone)->toDateString();
        $to = $in['to'] ?? Carbon::parse($from)->addDays(6)->toDateString();
        if ($to < $from || Carbon::parse($from)->diffInDays(Carbon::parse($to)) >= $maxDays) {
            throw ValidationException::withMessages(['to' => "Give a range of 1 to $maxDays days, to not before from."]);
        }

        return [$from, $to];
    }

    protected static function rangeSchema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->description('First day "YYYY-MM-DD" (default today)'),
            'to' => $schema->string()->description('Last day "YYYY-MM-DD" (default 7 days from from)'),
        ];
    }

    protected static function ownerSchema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer(),
            'page_id' => $schema->integer(),
            'project_id' => $schema->integer()->description('The project\'s Documents'),
        ];
    }

    /**
     * @template T of Model
     *
     * @param  T|null  $model
     * @return T
     */
    private function found(?Model $model, User $user, string $ability, string $key, string $message): Model
    {
        if (! $model || $user->cannot($ability, $model)) {
            throw ValidationException::withMessages([$key => $message]);
        }

        return $model;
    }

    /**
     * Tool theo lô (create_tasks, update_tasks): mảng `tasks` 1–50 mục, cả lô chung một batch nhật ký; mỗi mục chạy trong
     * savepoint riêng nên mục lỗi không để lại gì và không chặn mục khác. $fn trả phần thêm vào kết quả của mục.
     */
    protected function eachTask(Request $request, callable $fn): array
    {
        $items = $request->validate(['tasks' => 'required|array|min:1|max:50', 'tasks.*' => 'array'])['tasks'];
        $results = [];
        $batch = app(AuditService::class)->batch(function () use ($items, $fn, &$results) {
            foreach (array_values($items) as $i => $item) {
                // Như ConvertEmptyStringsToNull của web: "" thành null để luật validate xét như giao diện (tên rỗng bị chặn)
                $item = array_map(fn ($v) => $v === '' ? null : $v, $item);
                try {
                    $results[] = ['index' => $i, 'ok' => true] + DB::transaction(fn () => $fn($item));
                } catch (ValidationException $e) {
                    $results[] = ['index' => $i, 'ok' => false, 'error' => collect($e->errors())->flatten()->implode(' ')];
                } catch (ModelNotFoundException) { // ví dụ dự án vừa bị xóa giữa chừng
                    $results[] = ['index' => $i, 'ok' => false, 'error' => 'Not found.'];
                }
            }
        });

        $succeeded = count(array_filter(array_column($results, 'ok')));

        return ['results' => $results, 'succeeded' => $succeeded] + ($succeeded ? ['batch_id' => $batch] : []); // batch_id cho undo
    }

    /**
     * Field của dự án hoặc field cá nhân của chính người dùng (My tasks), để agent đặt field_values. Field cá nhân của người
     * khác không bao giờ vào đây (BR04.04).
     */
    protected function fields(Project|User $owner, User $viewer): array
    {
        return $owner->fields()->with('project')->orderBy('position')->get()
            ->map(fn (Field $f) => $this->presentField($f, $viewer))->all();
    }

    /** Tóm tắt một field (dùng chung cho get_project, get_project_tasks, create_field, update_field). */
    protected function presentField(Field $f, User $viewer): array
    {
        $isSelect = str_ends_with($f->type, 'select');

        return [
            'id' => $f->id,
            'name' => $f->name,
            'type' => $f->type,
            'is_section' => $f->system_key === Field::SECTION,
            'editable' => $f->editableBy($viewer),
        ] + ($isSelect ? [
            'options' => array_map(
                fn ($o) => ['id' => $o['id'], 'name' => $o['name']] + (isset($o['color']) ? ['color' => $o['color']] : []),
                $f->options ?? [],
            ),
            'version' => $f->version(),
        ] : []) + ($f->format ? ['format' => $f->format] : []);
    }

    /** Tóm tắt một tab view (dùng chung cho get_project, create_view, update_view). */
    protected function presentView(View $v): array
    {
        $cfg = array_diff_key($v->config ?? [], ['key' => 1]);

        return [
            'id' => $v->id,
            'key' => ViewService::key($v),
            'name' => $v->name,
            'type' => $v->type,
            'is_default' => (bool) $v->is_default,
            'config' => $cfg ?: (object) [],
        ];
    }

    /** Cột chung của create_tasks, update_tasks; luật chép từ TaskRequest. */
    protected static function taskRules(): array
    {
        return [
            'due' => ['sometimes', 'nullable', ...TaskRequest::DATE],
            'start' => ['sometimes', 'nullable', ...TaskRequest::DATE],
            'estimate' => ['sometimes', 'nullable', 'integer', 'min:5', 'max:1440'],
            'repeat' => ['sometimes', 'nullable', 'string', 'max:32', 'regex:'.TaskDates::REPEAT_RULE],
            'is_milestone' => ['sometimes', 'boolean'],
            'field_values' => ['sometimes', 'array'],
        ];
    }

    /** start của MCP là start_date của TaskService. */
    protected static function serviceData(array $data, array $keys): array
    {
        if (array_key_exists('start', $data)) {
            $data['start_date'] = $data['start'];
        }

        return array_intersect_key($data, array_flip($keys));
    }

    protected static function taskSchema(JsonSchema $schema): array
    {
        return [
            'due' => $schema->string()->description('"YYYY-MM-DD" or "YYYY-MM-DDTHH:MM" in the user\'s timezone; null to clear'),
            'start' => $schema->string()->description('Start date, same format as due, not after the due date (needs a due date); null to clear'),
            'estimate' => $schema->integer()->description('Estimated minutes of the task, 5-1440; everyone who sees the task sees it'),
            'repeat' => $schema->string()->description('"daily", "weekly:<days>" (0 = Sunday ... 6 = Saturday, e.g. "weekly:1,3"), "monthly", "yearly" or "periodic:<n>" (n days after completion); needs a due date; null to stop'),
            'is_milestone' => $schema->boolean()->description('Milestones have no start date or time blocks'),
            'field_values' => $schema->object()->description('{"<field id>": value} using "fields" from get_project_tasks / get_my_tasks: an option id for single_select (the section is one), an array of option ids for multi_select, an array of member ids for people, a number, text, or "YYYY-MM-DD"; null clears a field'),
        ];
    }

    protected static function itemSchema(JsonSchema $schema, array $properties): mixed
    {
        return $schema->array()->items($schema->object($properties))->min(1)->max(50)->description('1-50 tasks')->required();
    }

    const LOCAL_TIME = ['required', 'date_format:Y-m-d\TH:i'];

    /** start, end của khối giờ: giờ địa phương của người dùng → [Carbon UTC, Carbon UTC]. */
    protected function blockTimes(array $in, User $user): array
    {
        return [Carbon::createFromFormat('Y-m-d\TH:i', $in['start'], $user->timezone)->utc(), Carbon::createFromFormat('Y-m-d\TH:i', $in['end'], $user->timezone)->utc()];
    }

    protected function presentBlock(TimeBlock $block, User $user, PlannerService $planner): array
    {
        $local = fn ($at) => $at->copy()->tz($user->timezone)->toIso8601String();

        return ['time_block' => ['id' => $block->id, 'task_id' => $block->task_id, 'start' => $local($block->start_at), 'end' => $local($block->end_at)],
            'warnings' => $planner->warnings($block)]; // BR06.03: chồng giờ, khối sau hạn
    }

    /** Tham số limit dùng chung: mặc định $default, tối đa MAX. */
    protected function limit(Request $request, int $default = 50): int
    {
        return $request->validate(['limit' => 'nullable|integer|min:1|max:'.self::MAX])['limit'] ?? $default;
    }

    protected static function limitSchema(JsonSchema $schema): mixed
    {
        return $schema->integer()->description('Max items to return (1-'.self::MAX.', default 50)');
    }

    /** Việc ở dạng gọn (chưa xong trước, hạn gần trước, không hạn sau cùng), lấy thêm một dòng để biết còn nữa không. */
    protected function briefTasks(Builder $query, int $limit, User $user, ?string $newestBy = null): array
    {
        $rows = $query->with(TaskPresenter::BRIEF_WITH)
            ->when($newestBy, fn ($q, $col) => $q->orderByDesc($col)->orderByDesc('id'), // search_tasks sort: mới nhất trước
                fn ($q) => $q->orderByRaw("status = 'done'")->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id'))
            ->limit($limit + 1)->get();

        return [
            'tasks' => $rows->take($limit)->map(fn ($t) => TaskPresenter::brief($t, $user))->values()->all(),
            'truncated' => $rows->count() > $limit,
        ];
    }
}
