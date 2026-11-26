<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use App\Services\MyTasksService;
use App\Services\TaskPresenter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_project_report')]
#[Description('Progress of a project for a status report: task counts like its Dashboard, tasks completed since a day (default 7 days ago), overdue tasks, tasks due in the next 7 days, and each member\'s contribution (assigned, done, story points, share, updates, comments). Lists are capped at 50.')]
#[IsReadOnly]
class GetProjectReportTool extends KairoTool
{
    const LIST = 50;

    public function handle(Request $request, MyTasksService $state): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['project_id' => 'required|integer', 'since' => 'nullable|date_format:Y-m-d']);
        $project = $this->findProject($in['project_id'], $user);
        $since = Carbon::parse($in['since'] ?? now($user->timezone)->subDays(7)->toDateString(), $user->timezone)->utc();
        $dash = $state->dashboard($user, $project);
        $tasks = fn () => $project->tasks()->with(TaskPresenter::BRIEF_WITH);
        $brief = fn ($rows) => $rows->map(fn (Task $t) => TaskPresenter::brief($t, $user))->all();

        return Response::structured([
            'project' => $project->only('id', 'name', 'status') + ['due_date' => $project->due_date?->toDateString(), 'archived' => (bool) $project->archived_at],
            'counts' => array_map('count', $dash['cards']), // việc cấp trên, không tính mốc (như Dashboard)
            'completed_since' => $brief($tasks()->where('status', Task::DONE)->where('completed_at', '>=', $since)->latest('completed_at')->limit(self::LIST)->get()),
            'overdue' => $brief($tasks()->where('status', Task::TODO)->where('due_at', '<', now())->orderBy('due_at')->limit(self::LIST)->get()),
            'due_next_7_days' => $brief($tasks()->where('status', Task::TODO)->whereBetween('due_at', [now(), now()->addDays(7)])->orderBy('due_at')->limit(self::LIST)->get()),
            // People::labels thêm "(email)" khi trùng tên; MCP không trả email người khác
            'contribution' => array_map(fn ($r) => ['name' => preg_replace('/\s\([^()]*@[^()]*\)$/', '', $r['name'])] + array_diff_key($r, ['task_ids' => 0]), $dash['contribution']['rows']),
            'uses_story_points' => $dash['contribution']['points'],
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->required(),
            'since' => $schema->string()->description('"YYYY-MM-DD" for completed_since (default 7 days ago)'),
        ];
    }
}
