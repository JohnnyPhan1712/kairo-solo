<?php

namespace App\Mcp\Tools;

use App\Models\CalendarEvent;
use App\Services\AuditService;
use App\Services\IcsSyncService;
use App\Services\TaskPresenter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('convert_calendar_event')]
#[Description('Turn an event from one of the user\'s Task calendars (event_id from get_schedule busy items) into a task in My tasks, like Convert in Kairo: a deadline becomes the due date, an event with a duration gets a time block at its time. Events from Event calendars are busy time only. If it was converted before, returns that task. The batch_id can be passed to undo.')]
class ConvertCalendarEventTool extends KairoTool
{
    public function handle(Request $request, IcsSyncService $ics, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $event = CalendarEvent::find($request->validate(['event_id' => 'required|integer'])['event_id']);
        // như CalendarEventController::convert: chỉ lịch của chính mình; nguồn trong Trash thì không còn
        if (! $event || ! $event->source || $user->cannot('manage', $event->source)) {
            throw ValidationException::withMessages(['event_id' => 'Event not found.']);
        }
        $result = [];
        $batch = $audit->batch(function () use ($ics, $event, $user, &$result) {
            $result = $ics->convert($event, $user);
        });
        [$task, $created] = $result;

        return Response::structured(['task' => TaskPresenter::brief($task->fresh(TaskPresenter::BRIEF_WITH), $user), 'created' => $created,
            'time_block' => $task->timeBlocks()->where('start_at', $event->start_at)->exists()] + ($created ? ['batch_id' => $batch] : []));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['event_id' => $schema->integer()->required()];
    }
}
