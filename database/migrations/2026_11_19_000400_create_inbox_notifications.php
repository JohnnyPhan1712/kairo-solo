<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-11-19: Inbox kiểu Asana (Activity, Bookmarks, Archive, @Mentioned). Mỗi dòng một thông báo của một người.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // App\Models\InboxNotification::TYPES
            $table->foreignId('task_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('data')->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('bookmarked_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        // Mục đang chờ xử lý trong Inbox cũ thành dòng chưa đọc ở Activity, không thì chúng biến mất khỏi Inbox
        $rows = DB::table('tasks')->whereNull('deleted_at')->whereNotNull('assignee_id')->whereIn('status', ['inbox', 'pending'])
            ->get(['id', 'assignee_id', 'assigned_by', 'status', 'source', 'created_at', 'assigned_at'])
            ->map(fn ($t) => [
                'user_id' => $t->assignee_id, 'task_id' => $t->id,
                'type' => $t->status === 'pending' ? 'assigned' : ($t->source === 'email' ? 'email_issue' : 'calendar'),
                'actor_id' => $t->status === 'pending' ? $t->assigned_by : null,
                'created_at' => $t->assigned_at ?? $t->created_at, 'updated_at' => $t->assigned_at ?? $t->created_at,
            ]);
        $rows->chunk(500)->each(fn ($c) => DB::table('inbox_notifications')->insert($c->values()->all()));
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_notifications');
    }
};
