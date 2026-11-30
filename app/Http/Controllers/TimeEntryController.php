<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\TimeEntryService;
use Illuminate\Http\Request;

/** Ghi giờ của việc dự án (UC07.01, BR07.01). Mỗi câu trả lời là danh sách mới nhất của việc kèm tổng. */
class TimeEntryController extends Controller
{
    public function __construct(private TimeEntryService $time) {}

    public function index(Request $request, Task $task)
    {
        $this->authorize('viewAny', [TimeEntry::class, $task]);

        return response()->json($this->time->of($task, $request->user()));
    }

    public function store(Request $request, Task $task)
    {
        $this->authorize('create', [TimeEntry::class, $task]);
        $this->time->log($task, $request->user(), $this->validated($request, 'required'));

        return response()->json($this->time->of($task, $request->user()), 201);
    }

    /** General work on project (Timesheets): trả lần ghi vừa tạo. */
    public function storeGeneral(Request $request, Project $project)
    {
        $this->authorize('createGeneral', [TimeEntry::class, $project]);
        $entry = $this->time->logGeneral($project, $request->user(), $this->validated($request, 'required'));

        return response()->json(['id' => $entry->id], 201);
    }

    public function update(Request $request, TimeEntry $entry)
    {
        $this->authorize('update', $entry);
        $this->time->edit($entry, $this->validated($request, 'sometimes'));

        return response()->json($this->time->of($this->shownTask($request, $entry), $request->user()));
    }

    public function destroy(Request $request, TimeEntry $entry)
    {
        $this->authorize('update', $entry);
        $batch = $this->time->delete($entry);

        return response()->json(['batch_id' => $batch] + $this->time->of($this->shownTask($request, $entry), $request->user()));
    }

    /** Khối Time của Dashboard dự án: chỉ giờ, mọi thành viên. */
    public function summary(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        abort_unless($project->time_tracking, 403);
        $period = $request->validate(['period' => ['sometimes', 'in:'.implode(',', TimeEntryService::PERIODS)]])['period'] ?? 'all';

        return response()->json($this->time->summary($project, $request->user(), $period));
    }

    /** Dashboard My tasks: giờ của mình mỗi ngày. */
    public function daily(Request $request)
    {
        return response()->json($this->time->daily($request->user()));
    }

    /** Việc đã chuyển sang dự án người này không xem được thì không trả giờ của nó. */
    private function shownTask(Request $request, TimeEntry $entry): ?Task
    {
        return $entry->task && $request->user()->can('viewAny', [TimeEntry::class, $entry->task]) ? $entry->task : null;
    }

    private function validated(Request $request, string $minutes): array
    {
        return $request->validate([
            'minutes' => [$minutes, 'integer', 'between:1,'.TimeEntryService::DAY_MINUTES],
            'date' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:+1 year'],
            'billable' => ['sometimes', 'nullable', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string', 'max:500'],
        ], ['minutes.*' => 'Enter a time between 1 minute and 24 hours.', 'date.*' => 'Choose a valid date.', 'description.*' => 'Keep the description under 500 characters.']);
    }
}
