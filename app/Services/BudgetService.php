<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\ProjectMember;
use App\Models\ProjectRate;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Budget, đơn giá, chi phí của dự án (BR106): chỉ Chủ dự án. Mọi số tiền tính ở đây, bằng SQL trên số nguyên phút × DECIMAL,
 * cộng xong mới chia 60, trả ra dạng chuỗi 2 số lẻ.
 */
class BudgetService
{
    private const MONEY = 'cast(coalesce(sum(minutes * rate), 0) / 60 as decimal(20, 2)) as money';

    /**
     * Budget, Estimated, Actual của cả dự án; tiền theo người trong kỳ; Actual theo ngày; và những số còn thiếu.
     *
     * @return array<string, mixed>
     */
    public function summary(Project $project, User $viewer, string $period = 'all'): array
    {
        $budget = $this->budget($project);
        $range = TimeEntryService::range($period, now($viewer->timezone));
        $rates = ProjectRate::where('project_id', $project->id)->pluck('rate', 'user_id');
        $members = $project->members()->pluck('user_id')->flip();
        $cost = $this->costed($project)->when($range, fn ($q) => $q->whereBetween('spent_on', $range))
            ->groupBy('time_entries.user_id')->selectRaw('time_entries.user_id as who, '.self::MONEY)->toBase()->pluck('money', 'who');
        $elsewhere = fn () => TimeEntryService::elsewhere($this->costed($project), $project);

        return [
            'enabled' => $budget->enabled,
            'amount' => $budget->amount,
            'currency' => $budget->currency,
            'alert_percent' => $budget->alert_percent,
            'estimated' => $this->estimated($project),
            'actual' => $this->costed($project)->selectRaw(self::MONEY)->value('money'),
            'elsewhere' => $elsewhere()->selectRaw(self::MONEY)->value('money'),
            'elsewhere_minutes' => (int) $elsewhere()->sum('minutes'),
            'people' => $this->people($project)->map(fn (string $name, int $id) => ['id' => $id, 'name' => $name, 'former' => ! $members->has($id),
                'rate' => $rates[$id] ?? null, 'cost' => $cost[$id] ?? '0.00'])->values()->all(),
            'days' => $this->costed($project)->groupBy('spent_on')->orderBy('spent_on')->selectRaw('spent_on as day, '.self::MONEY)->toBase()->get()
                ->map(fn ($d) => ['day' => $d->day, 'cost' => $d->money])->all(),
            // Số thiếu: người có giờ chưa có đơn giá; việc chưa xong chưa có Estimate (trừ việc cha đã có việc con được ước tính); việc có Estimate chưa giao
            'no_rate' => $this->worked($project)->diff($rates->keys())->values()->all(),
            'no_estimate' => $project->tasks()->where('is_milestone', false)->where('status', '!=', Task::DONE)->whereNull('estimate_minutes')
                ->whereDoesntHave('subtasks', fn ($q) => $q->whereNotNull('estimate_minutes'))->pluck('tasks.id')->all(),
            'unassigned' => $project->tasks()->where('is_milestone', false)->whereNotNull('estimate_minutes')->whereNull('assignee_id')->pluck('tasks.id')->all(),
        ];
    }

    /**
     * Chỉ các khóa có mặt được đổi; đơn giá null là xóa.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Project $project, array $data): void
    {
        if (! empty($data['enabled']) && ! $project->time_tracking) {
            throw ValidationException::withMessages(['enabled' => 'Turn on Time tracking first.']);
        }
        $rates = $data['rates'] ?? [];
        if (array_diff_key($rates, $this->people($project)->all())) {
            throw ValidationException::withMessages(['rates' => 'Set rates only for people who work on this project.']);
        }
        DB::transaction(function () use ($project, $data, $rates) {
            ProjectBudget::firstOrCreate(['project_id' => $project->id]);
            $budget = ProjectBudget::lockForUpdate()->findOrFail($project->id)->fill(array_diff_key($data, ['rates' => 1]));
            if ($budget->isDirty(['amount', 'alert_percent'])) {
                $budget->alerted = 0; // C9: đổi budget hoặc ngưỡng thì tính lại
            }
            $budget->save();
            foreach ($rates as $id => $rate) {
                $row = ['project_id' => $project->id, 'user_id' => $id];
                $rate === null ? ProjectRate::where($row)->delete() : ProjectRate::updateOrCreate($row, ['rate' => $rate]);
            }
        });
    }

    /** C9, BR107: Actual chạm ngưỡng hoặc 100% budget thì báo Inbox của Chủ dự án, mỗi mức một lần; nhảy qua cả hai chỉ báo 100%. */
    public function alerts(): void
    {
        $open = ProjectBudget::where('enabled', true)->whereNotNull('amount')->where('alerted', '<', 100)
            ->whereIn('project_id', Project::where('time_tracking', true)->whereNull('archived_at')->select('id'))->get();
        $projects = Project::whereKey($open->modelKeys())->get()->keyBy('id');
        foreach ($open as $budget) {
            try {
                $projects->has($budget->project_id) && $this->alert($projects[$budget->project_id], $budget);
            } catch (\Throwable $e) {
                report($e); // một dự án lỗi không chặn các dự án sau
            }
        }
    }

    private function alert(Project $project, ProjectBudget $budget): void
    {
        $level = $this->level($project, $budget);
        $owners = $level > $budget->alerted ? $project->users()->wherePivot('role', ProjectMember::OWNER)->where('is_locked', false)->get(['users.id']) : [];
        if (! count($owners)) {
            return; // không có ai nhận thì chưa tính là đã báo
        }
        DB::transaction(function () use ($project, $budget, $level, $owners) {
            // giành quyền báo: lần chạy chồng, hoặc budget vừa đổi, thì không có dòng nào được cập nhật
            $won = ProjectBudget::whereKey($budget->project_id)->where('alerted', $budget->alerted)->where('amount', $budget->amount)
                ->where('alert_percent', $budget->alert_percent)->update(['alerted' => $level]);
            foreach ($won ? $owners : [] as $owner) {
                InboxNotification::send($owner->id, 'budget', data: ['project_id' => $project->id, 'project' => $project->name, 'percent' => $level, 'url' => "/projects/{$project->id}?view=dashboard"]);
            }
        });
    }

    private function level(Project $project, ProjectBudget $budget): int
    {
        $units = 'coalesce(sum(minutes * rate), 0)';
        $row = $this->costed($project)->toBase()->selectRaw("$units >= cast(? as decimal(15, 2)) * 60 as full, $units * 100 >= cast(? as decimal(15, 2)) * 60 * {$budget->alert_percent} as near",
            [$budget->amount, $budget->amount])->first();

        return match (true) {
            (bool) $row?->full => 100,
            (bool) $row?->near => $budget->alert_percent,
            default => 0,
        };
    }

    private function budget(Project $project): ProjectBudget
    {
        return ProjectBudget::find($project->id) ?? new ProjectBudget(['project_id' => $project->id]);
    }

    /**
     * Giờ ghi của dự án kèm đơn giá người ghi (chưa có đơn giá thì null, tính 0).
     *
     * @return Builder<TimeEntry>
     */
    private function costed(Project $project): Builder
    {
        return TimeEntry::where('time_entries.project_id', $project->id)->leftJoin('project_rates', fn ($j) => $j
            ->on('project_rates.project_id', 'time_entries.project_id')->on('project_rates.user_id', 'time_entries.user_id'));
    }

    private function estimated(Project $project): string
    {
        return $project->tasks()->where('is_milestone', false)->whereNotNull('estimate_minutes')
            ->join('project_rates', fn ($j) => $j->on('project_rates.project_id', 'tasks.project_id')->on('project_rates.user_id', 'tasks.assignee_id'))
            ->selectRaw(str_replace('minutes', 'estimate_minutes', self::MONEY))->value('money');
    }

    /**
     * Người có giờ, đã ghi hoặc được ước tính.
     *
     * @return Collection<int, int>
     */
    private function worked(Project $project): Collection
    {
        return collect(TimeEntry::where('project_id', $project->id)->distinct()->pluck('user_id'))
            ->merge(TimeEntryService::estimates($project)->keys()->filter())->unique()->values();
    }

    /**
     * Người đặt được đơn giá: Chủ dự án, Editor, và ai đã có giờ hoặc đơn giá (kể cả đã rời): id → tên.
     *
     * @return Collection<int, string>
     */
    private function people(Project $project): Collection
    {
        $ids = $project->members()->where('role', '!=', ProjectMember::VIEWER)->pluck('user_id')
            ->merge($this->worked($project))->merge(ProjectRate::where('project_id', $project->id)->pluck('user_id'));

        return User::whereIn('id', $ids)->orderBy('name')->pluck('name', 'id');
    }
}
