<?php

namespace App\Mcp\Tools;

use App\Http\Requests\TaskRequest;
use App\Models\Meeting;
use App\Services\AuditService;
use App\Services\MeetingAiService;
use App\Services\MeetingService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('accept_meeting_suggestions')]
#[Description('Turn a meeting\'s suggested tasks (ids from get_meeting) into tasks in the meeting\'s project, or My tasks for a private meeting. Title, assignee (a user id from get_meeting people, null for nobody) and due (null for none) can be changed; omitted ones keep the suggestion\'s. Ask the user which suggestions to add first; dismissing suggestions is done in Kairo. The batch_id can be passed to undo the new tasks.')]
class AcceptMeetingSuggestionsTool extends KairoTool
{
    public function handle(Request $request, MeetingService $meetings, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        // luật chép từ MeetingController::addSuggestions
        $in = $request->validate([
            'meeting_id' => 'required|integer',
            // dismiss không có ở MCP (rà soát bảo mật đợt 3): gợi ý bị bỏ không hoàn tác được, câu lệnh giấu trong bản chép lời có thể xóa sạch
            'add' => 'required|array|min:1|max:'.MeetingAiService::MAX_SUGGESTIONS, 'add.*.id' => 'required|string|max:20|distinct',
            'add.*.title' => 'sometimes|filled|string|max:255', 'add.*.assignee_id' => 'sometimes|nullable|integer',
            'add.*.due' => ['sometimes', 'nullable', ...TaskRequest::DATE],
        ]);
        $meeting = Meeting::find($in['meeting_id']);
        if (! $meeting || $user->cannot('view', $meeting)) {
            throw ValidationException::withMessages(['meeting_id' => 'Meeting not found.']);
        }
        if ($user->cannot('update', $meeting)) {
            throw ValidationException::withMessages(['meeting_id' => 'You cannot add tasks from this meeting (not an editor, or archived project).']);
        }
        $known = collect($meeting->suggestions ?? [])->keyBy('id');
        $items = array_map(function ($item) use ($known) {
            $s = $known[$item['id']] ?? throw ValidationException::withMessages(['add' => "Suggestion {$item['id']} was already added or dismissed."]);

            return ['id' => $item['id'], 'title' => $item['title'] ?? $s['title'],
                'assignee' => array_key_exists('assignee_id', $item) ? $item['assignee_id'] : ($s['assignee'] ?? null),
                'due' => array_key_exists('due', $item) ? ($item['due'] ?? '') : ($s['due'] ?? '')];
        }, $in['add']);
        $made = [];
        $batch = $audit->batch(function () use ($meetings, $meeting, $user, $items, &$made) {
            $made = $meetings->addSuggestions($meeting, $user, $items);
        });

        return Response::structured(['created' => array_map(fn ($t) => $t->only('id', 'title', 'assignee_id'), $made),
            'suggestions_left' => count($meeting->fresh()->suggestions ?? []), 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'meeting_id' => $schema->integer()->required(),
            'add' => $schema->array()->items($schema->object([
                'id' => $schema->string()->required(),
                'title' => $schema->string(),
                'assignee_id' => $schema->integer()->description('From get_meeting people; null for nobody'),
                'due' => $schema->string()->description('"YYYY-MM-DD" or "YYYY-MM-DDTHH:MM"'),
            ]))->description('Suggestions to turn into tasks')->required(),
        ];
    }
}
