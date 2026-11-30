<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusDraft;
use App\Models\StatusUpdate;
use App\Services\MyTasksService;
use App\Services\StatusHighlightService;
use App\Services\StatusUpdateService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** BR04.08: trang soạn bài cập nhật trạng thái (toàn màn hình), bản nháp, mục nổi bật, nhắc thứ Sáu. */
class StatusDraftController extends Controller
{
    public function __construct(private StatusUpdateService $updates, private StatusHighlightService $highlights) {}

    public function store(Request $request, Project $project)
    {
        $this->authorize('edit', $project);
        $draft = $this->updates->draft($project, $request->user(), $request->validate(['status' => ['required', Rule::in(Project::STATUSES)]])['status']);

        return response()->json(['id' => $draft->id, 'url' => route('status-drafts.show', $draft)], 201);
    }

    /** Edit status update ở bài đã đăng. */
    public function revise(Request $request, StatusUpdate $update)
    {
        $this->authorize('update', $update);

        return response()->json(['url' => route('status-drafts.show', $this->updates->revise($update, $request->user()))]);
    }

    public function show(Request $request, StatusDraft $draft, MyTasksService $state)
    {
        $this->authorize('edit', $draft);
        $user = $request->user();
        $project = $draft->project;

        return view('projects.status-draft', [
            'project' => $project,
            'role' => $project->roleOf($user),
            'state' => $state->state($user, $project),
            'draft' => $this->updates->presentDraft($draft, $user),
            'counts' => $this->highlights->counts($project, $user),
            'reminder' => (bool) $project->members()->where('user_id', $user->id)->value('status_reminder'),
        ]);
    }

    /** Tự lưu khi gõ. */
    public function update(Request $request, StatusDraft $draft)
    {
        $this->authorize('edit', $draft);
        $data = $request->validate($this->rules());
        if ($request->has('collaborators')) {
            $this->authorize('own', $draft);
            $workers = $draft->project->members()->whereIn('role', ProjectMember::WORKERS)->where('user_id', '!=', $draft->author_id)->pluck('user_id');
            $data['collaborators'] = array_map('intval', $request->validate(['collaborators' => 'array|max:50', 'collaborators.*' => ['integer', 'distinct', Rule::in($workers)]])['collaborators'] ?? []);
        }
        $draft->update($data);

        return response()->json($this->updates->presentDraft($draft, $request->user()));
    }

    /** Post, hoặc Save changes khi đang sửa bài đã đăng. */
    public function publish(Request $request, StatusDraft $draft)
    {
        $this->authorize('edit', $draft);
        $update = $this->updates->publish($draft, $request->user(), $request->validate($this->rules()));

        return response()->json($this->updates->present($update, $request->user()));
    }

    public function destroy(StatusDraft $draft)
    {
        $this->authorize('own', $draft);
        $draft->delete();

        return response()->json(['deleted' => true]);
    }

    public function addHighlight(Request $request, StatusDraft $draft)
    {
        $this->authorize('edit', $draft);
        $of = $request->validate([
            'kind' => ['required', Rule::in([...StatusHighlightService::LISTS, ...StatusHighlightService::CHARTS])],
            'state' => ['sometimes', Rule::in(StatusHighlightService::STATES)],
            'weeks' => ['sometimes', 'integer', Rule::in(StatusHighlightService::WEEKS)],
        ]);

        return response()->json(['highlights' => $this->updates->highlight($draft, $request->user(), $of)]);
    }

    public function refreshHighlight(Request $request, StatusDraft $draft, string $key)
    {
        $this->authorize('edit', $draft);

        return response()->json(['highlights' => $this->updates->highlight($draft, $request->user(), [], $key)]);
    }

    public function removeHighlight(StatusDraft $draft, string $key)
    {
        $this->authorize('edit', $draft);

        return response()->json(['highlights' => $this->updates->dropHighlight($draft, $key)]);
    }

    /** Remind me to update every Friday: riêng của mình ở dự án này. */
    public function reminder(Request $request, Project $project)
    {
        $this->authorize('edit', $project);
        $on = $request->validate(['on' => 'required|boolean'])['on'];
        $project->members()->where('user_id', $request->user()->id)->update(['status_reminder' => $on]);

        return response()->json(['on' => (bool) $on]);
    }

    private function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::in(Project::STATUSES)], 'title' => 'sometimes|nullable|string|max:255', 'body' => 'sometimes|nullable|string|max:60000',
            'fields' => 'sometimes|array', 'fields.*' => ['string', 'distinct', Rule::in(StatusDraft::FIELDS)],
        ];
    }
}
