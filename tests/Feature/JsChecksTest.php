<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Chạy các file kiểm hàm thuần JS (`*.check.mjs`) bằng Node để `php artisan test` bắt luôn lỗi phía giao diện. */
class JsChecksTest extends TestCase
{
    public static function checks(): array
    {
        return [
            'tasks/helpers.js (webUrl, fileKind, moveKey)' => ['resources/js/tasks.check.mjs'],
            'Dashboard My tasks (projectProgressRows)' => ['resources/js/tasks/view-dashboard.check.mjs'],
            'Dashboard, khối Time (columns, memberRows)' => ['resources/js/tasks/view-time.check.mjs'],
            'Timesheets (monday, weekLabel, grid)' => ['resources/js/modules/timesheet.check.mjs'],
            'Dashboard, khối Budget (money, budgetBar, costLine)' => ['resources/js/tasks/view-budget.check.mjs'],
            'tìm kiếm thanh trên (tên dự án)' => ['resources/js/modules/search.check.mjs'],
            'cột ngày của Planner (buildDays, parseMins)' => ['resources/js/planner-days.check.mjs'],
            'Export as Markdown của Page (toMarkdown)' => ['resources/js/markdown.check.mjs'],
        ];
    }

    #[DataProvider('checks')]
    public function test_js_check_passes(string $file): void
    {
        if (! Process::run('node --version')->successful()) {
            $this->markTestSkipped('Node is not installed.');
        }

        $run = Process::path(base_path())->run(['node', $file]);

        $this->assertTrue($run->successful(), $run->errorOutput().$run->output());
    }
}
