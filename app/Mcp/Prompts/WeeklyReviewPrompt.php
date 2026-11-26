<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;

/** MCP đợt 3: rà soát tuần (như Weekly review của Asana), chỉ gợi ý, người dùng duyệt mới sửa. */
#[Name('weekly_review')]
#[Description('Review my week and plan the next one')]
class WeeklyReviewPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        return Response::text(<<<'TXT'
            Run my weekly review in Kairo.
            1. Call get_me, then search_tasks with completed_since 7 days ago (sort completed) for what I finished, search_tasks with overdue: true, and get_workload for the next 7 days.
            2. Summarise: done this week, still overdue, days of next week that are overloaded or free.
            3. Suggest changes (new due dates, what to plan where, what to drop) and ask me before changing anything with update_tasks, plan_task or create_time_block.
            TXT);
    }
}
