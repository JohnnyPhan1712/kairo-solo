<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Rà soát Đợt 15.
// D2: việc dự án chờ Accept có trạng thái riêng `pending`; `inbox` chỉ còn là mục chưa phân loại của tôi (việc cá nhân).
// D4: người giao, lúc giao lưu ở tasks.assigned_by, assigned_at (điền từ nhật ký: lần đặt người phụ trách gần nhất).
// D5: mỗi dự án (hoặc mỗi người) chỉ một field cho mỗi system_key và một tab mặc định. Dữ liệu đang trùng thì dừng trước
// khi đổi gì (MySQL không chạy DDL trong transaction), báo id để sửa tay rồi chạy lại.
return new class extends Migration
{
    public function up(): void
    {
        $this->failOnDuplicates();

        Schema::table('tasks', function (Blueprint $t) {
            $t->foreignId('assigned_by')->nullable()->after('assignee_id')->constrained('users')->nullOnDelete();
            $t->timestamp('assigned_at')->nullable()->after('assigned_by');
        });
        DB::table('tasks')->whereNotNull('project_id')->where('status', 'inbox')->update(['status' => 'pending']);

        $latest = DB::table('audit_logs')->where('auditable_type', 'task')->whereNotNull('new_values->assignee_id')
            ->groupBy('auditable_id')->selectRaw('MAX(id) AS id');
        DB::table('audit_logs as l')->joinSub($latest, 'm', 'm.id', '=', 'l.id')
            ->join('tasks as t', 't.id', '=', 'l.auditable_id')->whereNotNull('t.assignee_id')
            ->select('t.id', 'l.user_id', 'l.created_at')->orderBy('t.id')->get()
            ->each(fn ($r) => DB::table('tasks')->where('id', $r->id)->update(['assigned_by' => $r->user_id, 'assigned_at' => $r->created_at]));

        Schema::table('fields', function (Blueprint $t) {
            $t->unique(['project_id', 'system_key']); // NULL không trùng nhau: field thường (system_key NULL) không vướng
            $t->unique(['user_id', 'system_key']);
        });
        foreach (['project_id', 'user_id'] as $owner) {
            DB::statement(Schema::getConnection()->getDriverName() === 'mysql'
                ? "CREATE UNIQUE INDEX views_default_{$owner}_unique ON views ((IF(is_default, {$owner}, NULL)))"
                : "CREATE UNIQUE INDEX views_default_{$owner}_unique ON views ({$owner}) WHERE is_default");
        }

        // Cột có hành động ON DELETE CASCADE vẫn dùng được trong CHECK (như comments_chk_1)
        DB::statement("ALTER TABLE tasks ADD CONSTRAINT tasks_chk_3 CHECK (status IN ('todo', 'done')
            OR (status = 'inbox' AND project_id IS NULL) OR (status = 'pending' AND project_id IS NOT NULL))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE tasks DROP CONSTRAINT tasks_chk_3');
        foreach (['project_id', 'user_id'] as $owner) {
            Schema::table('views', fn (Blueprint $t) => $t->dropIndex("views_default_{$owner}_unique"));
        }
        Schema::table('fields', function (Blueprint $t) {
            // MySQL dùng khóa duy nhất làm chỉ mục cho khóa ngoại (đã bỏ chỉ mục riêng): thêm lại trước khi bỏ
            $t->index('project_id');
            $t->index('user_id');
            $t->dropUnique(['project_id', 'system_key']);
            $t->dropUnique(['user_id', 'system_key']);
        });
        DB::table('tasks')->where('status', 'pending')->update(['status' => 'inbox']);
        Schema::table('tasks', function (Blueprint $t) {
            $t->dropConstrainedForeignId('assigned_by');
            $t->dropColumn('assigned_at');
        });
    }

    private function failOnDuplicates(): void
    {
        $found = [];
        foreach (['project_id', 'user_id'] as $owner) {
            DB::table('fields')->whereNotNull($owner)->whereNotNull('system_key')->groupBy($owner, 'system_key')->havingRaw('COUNT(*) > 1')
                ->selectRaw("$owner AS owner, system_key, GROUP_CONCAT(id) AS ids")->get()
                ->each(function ($r) use (&$found, $owner) {
                    $found[] = "fields $owner=$r->owner system_key=$r->system_key: id $r->ids";
                });
            DB::table('views')->whereNotNull($owner)->where('is_default', true)->groupBy($owner)->havingRaw('COUNT(*) > 1')
                ->selectRaw("$owner AS owner, GROUP_CONCAT(id) AS ids")->get()
                ->each(function ($r) use (&$found, $owner) {
                    $found[] = "views $owner=$r->owner is_default: id $r->ids";
                });
        }
        if ($found) {
            throw new RuntimeException("Duplicate rows block the new unique keys, fix them and migrate again:\n".implode("\n", $found));
        }
    }
};
