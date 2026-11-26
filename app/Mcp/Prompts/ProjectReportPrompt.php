<?php

namespace App\Mcp\Prompts;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Prompt;
use Laravel\Mcp\Server\Prompts\Argument;

/** MCP đợt 3: báo cáo tiến độ dự án; đăng Messages, đổi trạng thái chỉ khi người dùng đồng ý. */
#[Name('project_report')]
#[Description('Write a project status report')]
class ProjectReportPrompt extends Prompt
{
    public function handle(Request $request): Response
    {
        $id = is_numeric($request->get('project_id')) ? (int) $request->get('project_id') : 0;
        $which = $id ? "project $id" : 'the project I name (find it with list_projects)';

        return Response::text(<<<TXT
            Write a status report for Kairo {$which}.
            1. Call get_project_report (completed in the last 7 days, overdue, due soon, contribution) and get_messages for recent updates.
            2. Write a short report: overall status (on track, at risk or off track, and why), done this week, risks (overdue, unassigned), next steps, who did what.
            3. Ask me whether to post it with post_message and whether to set the project status with update_project. Post nothing without my OK.
            TXT);
    }

    public function arguments(): array
    {
        return [new Argument('project_id', 'Project id from list_projects', true)];
    }
}
