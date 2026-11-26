<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

/** MCP đợt 3: lời dặn có sẵn cho agent (gọi tool nào, theo thứ tự nào, hỏi người dùng trước khi ghi). */
#[Name('plan_my_day')]
#[Description('Plan a day with time blocks')]
class PlanMyDayPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $date = $request->get('date');
        $date = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}\z/', $date) ? $date : 'today';

        return Response::text(<<<TXT
            Help me plan {$date} in Kairo.
            1. Call get_me (timezone, working hours, Out of office), get_schedule for that day, get_workload for that day and get_my_tasks.
            2. Pick what fits: overdue and due-soon tasks first, then tasks planned for the day. Use find_free_time for open slots.
            3. Show me the plan (task, start-end, why) and ask before writing anything.
            4. After I agree, create the time blocks with create_time_block (or plan_task for a day without a time) and tell me the result. Do not delete anything.
            TXT);
    }

    public function arguments(): array
    {
        return [new Argument('date', 'Day "YYYY-MM-DD" (default today)')];
    }
}
