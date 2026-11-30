<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-12-01, như Asana: collaborator của việc dự án (người theo dõi, nhận Inbox, email gom). Chạy bù như lúc tự thêm:
// người tạo, người phụ trách, người bình luận, người được @ (mô tả, bình luận); chỉ người còn là thành viên dự án.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_collaborators', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['task_id', 'user_id']);
            $table->index('user_id');
        });

        $now = null; // chạy bù để trống lúc: email gom coi như đã theo dõi từ đầu (DigestService)
        $people = DB::table('tasks')->whereNotNull('project_id')->select('id', 'project_id', 'creator_id as user_id')
            ->unionAll(DB::table('tasks')->whereNotNull('project_id')->whereNotNull('assignee_id')->select('id', 'project_id', 'assignee_id'))
            ->unionAll(DB::table('comments')->join('tasks', 'tasks.id', '=', 'comments.task_id')->whereNotNull('tasks.project_id')
                ->select('tasks.id', 'tasks.project_id', 'comments.author_id'))
            ->unionAll(DB::table('mention_logs')->join('tasks', 'tasks.id', '=', 'mention_logs.mentionable_id')
                ->where('mention_logs.mentionable_type', 'task')->whereNotNull('tasks.project_id')
                ->select('tasks.id', 'tasks.project_id', 'mention_logs.user_id'));
        DB::statement('INSERT IGNORE INTO task_collaborators (task_id, user_id, created_at) SELECT p.id, p.user_id, ? FROM ('.$people->toSql().') p '
            .'JOIN project_members m ON m.project_id = p.project_id AND m.user_id = p.user_id', [$now, ...$people->getBindings()]);

        // @ trong bình luận nằm ở cột JSON comments.mentions: đọc theo lô
        DB::table('comments')->join('tasks', 'tasks.id', '=', 'comments.task_id')->whereNotNull('tasks.project_id')
            ->whereNotNull('comments.mentions')->select('comments.id', 'comments.task_id', 'comments.mentions', 'tasks.project_id')
            ->chunkById(1000, function ($rows) use ($now) {
                foreach ($rows as $r) {
                    $ids = array_map('intval', json_decode($r->mentions, true) ?: []);
                    $members = $ids ? DB::table('project_members')->where('project_id', $r->project_id)->whereIn('user_id', $ids)->pluck('user_id') : [];
                    foreach ($members as $id) {
                        DB::table('task_collaborators')->insertOrIgnore(['task_id' => $r->task_id, 'user_id' => $id, 'created_at' => $now]);
                    }
                }
            }, 'comments.id', 'id');
    }

    public function down(): void
    {
        Schema::dropIfExists('task_collaborators');
    }
};
