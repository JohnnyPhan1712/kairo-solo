<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectBudget;
use App\Services\BudgetService;
use App\Services\TimeEntryService;
use Illuminate\Http\Request;

/** Budget, đơn giá của dự án (UC07.03, BR07.03): chỉ Chủ dự án. */
class BudgetController extends Controller
{
    public function __construct(private BudgetService $budgets) {}

    public function show(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        $period = $request->validate(['period' => ['sometimes', 'in:'.implode(',', TimeEntryService::PERIODS)]])['period'] ?? 'all';

        return response()->json($this->budgets->summary($project, $request->user(), $period));
    }

    public function update(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        abort_if((bool) $project->archived_at, 403, 'Archived projects are read-only.');
        $this->budgets->update($project, $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'kind' => ['sometimes', 'in:'.implode(',', ProjectBudget::KINDS)],
            'entries' => ['sometimes', 'in:'.implode(',', ProjectBudget::ENTRIES)],
            'minutes' => ['sometimes', 'nullable', 'integer', 'between:1,60000000'],
            'amount' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999999'],
            'currency' => ['sometimes', 'in:'.implode(',', ProjectBudget::CURRENCIES)],
            'alert_percent' => ['sometimes', 'integer', 'between:1,99'],
            'rates' => ['sometimes', 'array', 'max:500'],
            'rates.*' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ], ['amount.*' => 'Enter a budget above 0, up to 2 decimals.', 'minutes.*' => 'Enter a budget above 0 and up to 1,000,000 hours.', 'alert_percent.*' => 'Enter a percentage from 1 to 99.', 'rates.*' => 'Enter a rate of 0 or more, up to 2 decimals.']));

        return response()->json($this->budgets->summary($project, $request->user()));
    }
}
