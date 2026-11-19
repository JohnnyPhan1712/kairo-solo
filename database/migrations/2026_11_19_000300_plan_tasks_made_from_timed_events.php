<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-11-19: việc tạo từ sự kiện có độ dài (buổi học) giờ có ước lượng, khối giờ đúng giờ sự kiện và hạn lúc kết thúc
// (IcsSyncService::makeTask), sự kiện đã thành việc không còn là giờ bận. Việc cũ còn y như lúc tạo (todo, hạn = lúc bắt
// đầu, chưa có khối) của sự kiện chưa kết thúc thì đổi theo, để giờ học không biến mất khỏi Planner. Không ghi nhật ký.
return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('calendar_events as e')->join('tasks as t', 't.id', '=', 'e.task_id')
            ->where('e.all_day', false)->whereColumn('e.end_at', '>', 'e.start_at')->where('e.end_at', '>', now())
            ->whereRaw('TIMESTAMPDIFF(MINUTE, e.start_at, e.end_at) <= 1440')
            ->where('t.status', 'todo')->whereNull('t.deleted_at')->whereColumn('t.due_at', 'e.start_at')->whereNotNull('t.assignee_id')
            ->whereNotExists(fn ($q) => $q->from('time_blocks as b')->whereColumn('b.task_id', 't.id'))
            ->get(['t.id', 't.assignee_id', 't.estimate_minutes', 'e.start_at', 'e.end_at']);
        foreach ($rows as $r) {
            DB::transaction(function () use ($r) {
                $mins = (int) round((strtotime($r->end_at) - strtotime($r->start_at)) / 60);
                DB::table('tasks')->where('id', $r->id)->update(['due_at' => $r->end_at, 'estimate_minutes' => $r->estimate_minutes ?? $mins, 'planned_on' => null]);
                DB::table('time_blocks')->insert(['task_id' => $r->id, 'user_id' => $r->assignee_id, 'start_at' => $r->start_at, 'end_at' => $r->end_at]);
            });
        }
    }

    public function down(): void {}
};
