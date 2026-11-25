<?php

namespace App\Mcp\Tools;

use App\Models\Project;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\AuditService;
use App\Services\PlannerService;
use App\Services\TaskPresenter;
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
        app(AuditService::class)->batch(function () use ($items, $fn, &$results) {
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

        return ['results' => $results, 'succeeded' => count(array_filter(array_column($results, 'ok')))];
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
            'warnings' => $planner->warnings($block)]; // BR24: chồng giờ, khối sau hạn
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
    protected function briefTasks(Builder $query, int $limit, User $user): array
    {
        $rows = $query->with(TaskPresenter::BRIEF_WITH)
            ->orderByRaw("status = 'done'")->orderByRaw('due_at IS NULL')->orderBy('due_at')->orderBy('id')
            ->limit($limit + 1)->get();

        return [
            'tasks' => $rows->take($limit)->map(fn ($t) => TaskPresenter::brief($t, $user))->values()->all(),
            'truncated' => $rows->count() > $limit,
        ];
    }
}
