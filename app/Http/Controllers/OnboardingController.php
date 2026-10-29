<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\PlannerService;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Hướng dẫn lần đầu ba bước (UC36, FR36, BR40): giờ làm việc → link .ics → xếp việc đầu tiên. Bước 2 gọi thẳng
 * POST /calendar-sources (UC25). Người mới (onboarded_at rỗng) được đưa tới đây từ Schedule và sau khi vào dự án qua lời
 * mời (UC39 5a); next là nơi về khi xong.
 */
class OnboardingController extends Controller
{
    public function __construct(private PlannerService $planner, private TaskService $tasks) {}

    public function show(Request $request)
    {
        $user = $request->user();
        $hours = $user->workingHours()->orderBy('weekday')->get();
        $first = $hours->firstWhere('weekday', '>=', 1) ?? $hours->first();

        return view('account.onboarding', [
            'next' => $this->next($request->query('next')),
            'days' => collect([1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 0 => 'Sun'])
                ->map(fn ($n, $d) => ['d' => $d, 'n' => $n, 'on' => $hours->contains('weekday', $d)])->values(),
            'start' => substr($first->start_time ?? '08:00', 0, 5),
            'end' => substr($first->end_time ?? '17:00', 0, 5),
            // BR40: bước đã có dữ liệu thì đánh dấu xong. Tài khoản mới đã có giờ mặc định nên bước 1 chỉ tính là xong
            // khi đã qua hướng dẫn một lần (mở lại từ menu tài khoản)
            'done' => array_keys(array_filter([1 => (bool) $user->onboarded_at, 2 => $user->calendarSources()->exists(), 3 => $user->timeBlocks()->exists()])),
            'waiting' => Task::where('assignee_id', $user->id)->where('status', Task::TODO)->whereNull('parent_id')->where('is_milestone', false)
                ->orderByRaw('due_at IS NULL')->orderBy('due_at')->limit(5)->get()
                ->map(fn ($t) => ['id' => $t->id, 'title' => $t->title, 'due' => $t->due_at ? 'Due '.$t->due_at->tz($user->timezone)->format('M j') : 'No due date']),
        ]);
    }

    /** step: hours (bước 1), place (bước 3), finish (xong hoặc Skip all). */
    public function store(Request $request)
    {
        return match ($request->validate(['step' => ['required', 'in:hours,place,finish']])['step']) {
            'hours' => $this->hours($request),
            'place' => $this->place($request),
            'finish' => $this->finish($request),
        };
    }

    /** UC36 bước 5, 1a: ghi onboarded_at; mở lại từ menu thì giữ giá trị cũ (1c). */
    private function finish(Request $request)
    {
        $user = $request->user();
        if (! $user->onboarded_at) {
            $user->forceFill(['onboarded_at' => now()])->save();
        }

        return response()->json(['redirect' => $this->next($request->input('next'))]);
    }

    /** Bước 1: một khung giờ chung cho các ngày làm (sửa từng ngày ở Profile, UC03). */
    private function hours(Request $request)
    {
        $data = $request->validate([
            'days' => ['required', 'array', 'min:1'], 'days.*' => ['integer', 'between:0,6'],
            'start' => ['required', 'date_format:H:i'], 'end' => ['required', 'date_format:H:i', 'after:start'],
        ], ['days.required' => 'Pick at least one working day.', 'end.after' => 'The end must be after the start.']);
        DB::transaction(function () use ($request, $data) {
            $request->user()->workingHours()->delete();
            $request->user()->workingHours()->createMany(collect($data['days'])->unique()
                ->map(fn ($d) => ['weekday' => $d, 'start_time' => $data['start'], 'end_time' => $data['end']])->all());
        });

        return response()->noContent();
    }

    /** Bước 3 (UC23 1a): Put in first free slot; chưa có việc thì tạo việc todo từ tên vừa gõ (4b), không tạo việc mẫu. */
    private function place(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['task_id' => ['required_without:title', 'integer'], 'title' => ['required_without:task_id', 'string', 'max:255']]);
        $start = $this->planner->firstFree($user)
            ?? throw ValidationException::withMessages(['slot' => 'No free hour in your working hours in the next 14 days. Plan it by hand in Schedule, or skip this step.']);
        $task = isset($data['task_id']) ? Task::findOrFail($data['task_id']) : null;
        if ($task) {
            $this->authorize('update', $task);
        }

        $block = DB::transaction(function () use ($user, $task, $data, $start) {
            $task ??= $this->tasks->create($user, ['title' => $data['title']]);

            return $this->planner->create($user, $task, $start, $start->copy()->addHour());
        });
        $local = fn ($c) => $c->copy()->tz($user->timezone);

        return response()->json(['title' => $block->task->title,
            'when' => $local($block->start_at)->format('D M j, H:i').' to '.$local($block->end_at)->format('H:i')]);
    }

    /** Chỉ đường dẫn trong app (không mở chuyển hướng ra ngoài). */
    private function next(?string $next): string
    {
        return $next && preg_match('#^/(?![/\\\\])#', $next) ? $next : route('schedule', absolute: false);
    }
}
