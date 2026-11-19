<?php

use App\Models\Field;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-11-19 (như Asana): bỏ trạng thái `inbox`, `pending`. Việc đang ở đó thành `todo` và vào My tasks của người phụ trách
// (section đầu, cuối thứ tự); mục inbox không có người phụ trách thì gán người tạo. Việc trong Trash chỉ đổi trạng thái (khôi
// phục thì AuditService đặt lại như thường). Dòng thông báo cũ trong inbox_notifications giữ nguyên.
// Ghi thẳng bằng DB (không qua model) để không sinh nhật ký, không gửi thông báo "assigned".
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')->whereNull('deleted_at')->whereIn('status', ['inbox', 'pending'])->orderBy('id')
            ->get(['id', 'assignee_id', 'creator_id', 'field_values'])
            ->each(function ($t) {
                $owner = User::find($t->assignee_id ?? $t->creator_id);
                $section = Field::sectionOf($owner);
                $values = json_decode($t->field_values ?? 'null', true) ?: [];
                $values[$section->id] ??= $section->options[0]['id'];
                DB::table('tasks')->where('id', $t->id)->update([
                    'status' => 'todo',
                    'assignee_id' => $owner->id,
                    'field_values' => json_encode($values),
                    'my_position' => (int) DB::table('tasks')->where('assignee_id', $owner->id)->max('my_position') + 1,
                ]);
            });
        DB::table('tasks')->whereNotNull('deleted_at')->whereIn('status', ['inbox', 'pending'])->update(['status' => 'todo']);

        DB::statement('ALTER TABLE tasks DROP CONSTRAINT tasks_chk_3');
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_chk_3 CHECK (status IN ('todo', 'done'))");
    }

    public function down(): void
    {
        // Không đưa việc về inbox/pending được (không biết việc nào từng ở đó); chỉ nới lại ràng buộc
        DB::statement('ALTER TABLE tasks DROP CONSTRAINT tasks_chk_3');
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_chk_3 CHECK (status IN ('todo', 'done')
            OR (status = 'inbox' AND project_id IS NULL) OR (status = 'pending' AND project_id IS NOT NULL))");
    }
};
