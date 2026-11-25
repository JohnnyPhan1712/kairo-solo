<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 18 bảng nghiệp vụ theo docs/notes/reports/assets/chapter_02/erd.dbml (users nằm ở migration mặc định).
 */
return new class extends Migration
{
    private const TABLES = [
        'audit_logs', 'inbound_emails', 'calendar_events', 'calendar_sources', 'attachments', 'pages',
        'views', 'fields', 'working_hours', 'reminder_logs', 'time_blocks', 'task_dependencies', 'comments',
        'tasks', 'messages', 'project_invitations', 'project_members', 'projects',
    ];

    public function up(): void
    {
        // ---------- Dự án ----------

        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('color', 20)->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('role', 10);
            // BR13: CSDL chặn hai chủ trong một dự án
            $table->tinyInteger('owner_flag')->nullable()->storedAs("IF(role = 'owner', 1, NULL)");
            $table->boolean('starred')->default(false);
            $table->unique(['project_id', 'user_id']);
            $table->unique(['project_id', 'owner_flag']);
        });

        Schema::create('project_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('email')->nullable();
            $table->string('role', 10);
            $table->string('token', 64)->unique();
            $table->foreignId('invited_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('title');
            $table->text('body');
            $table->json('mentions')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['project_id', 'created_at']);
        });

        // ---------- Việc ----------

        Schema::create('tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('tasks')->cascadeOnDelete();
            $table->foreignId('creator_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('status', 10);
            $table->date('start_date')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->boolean('is_milestone')->default(false);
            $table->double('position')->nullable(); // BR22: kéo thả đặt giữa hai việc nên cần số lẻ
            $table->double('my_position')->nullable();
            $table->string('source', 10)->default('manual');
            $table->string('source_ref')->nullable();
            $table->json('field_values')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['assignee_id', 'status']);
            $table->index(['project_id', 'status']);
            $table->index(['project_id', 'completed_at']);
            $table->index('due_at');
        });

        Schema::create('comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('message_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->text('body');
            $table->json('mentions')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['task_id', 'created_at']);
            $table->index(['message_id', 'created_at']);
        });

        Schema::create('task_dependencies', function (Blueprint $table) {
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('blocked_by_id')->constrained('tasks')->cascadeOnDelete();
            $table->primary(['task_id', 'blocked_by_id']);
        });

        Schema::create('time_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->index(['user_id', 'start_at']);
        });

        // ---------- Tài khoản ----------

        Schema::create('working_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->tinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->unique(['user_id', 'weekday']);
        });

        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('stage', 20);
            $table->dateTime('due_at');
            $table->timestamp('sent_at');
            $table->unique(['task_id', 'user_id', 'stage', 'due_at']);
        });

        // ---------- Tổ chức việc ----------

        Schema::create('fields', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->json('options')->nullable();
            $table->string('system_key', 20)->nullable();
            $table->integer('position');
        });

        Schema::create('views', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 20);
            $table->json('config')->nullable();
            $table->integer('position');
            $table->boolean('is_default')->default(false);
        });

        // ---------- Tài liệu ----------

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('icon', 32)->nullable();
            $table->json('content')->nullable();
            $table->text('content_text')->nullable();
            $table->json('field_values')->nullable();
            $table->integer('position');
            $table->foreignId('creator_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('project_id');
            $table->index('user_id');
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->string('attachable_type', 20);
            $table->unsignedBigInteger('attachable_id');
            $table->string('kind', 10);
            $table->string('name');
            $table->string('path', 500)->nullable();
            $table->string('url', 2048)->nullable();
            $table->integer('size')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->json('field_values')->nullable();
            $table->foreignId('creator_id')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['attachable_type', 'attachable_id']);
        });

        // ---------- Tích hợp lịch và email ----------

        Schema::create('calendar_sources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('url');
            $table->string('color', 20)->nullable();
            $table->boolean('send_to_inbox')->default(true);
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('calendar_sources')->cascadeOnDelete();
            $table->string('uid');
            $table->string('recurrence_id', 64)->default('');
            $table->string('title')->nullable();
            $table->dateTime('start_at');
            $table->dateTime('end_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->text('description')->nullable();
            $table->foreignId('task_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->unique(['source_id', 'uid', 'recurrence_id']);
            $table->index(['source_id', 'start_at']);
        });

        Schema::create('inbound_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('message_id');
            $table->string('subject')->nullable();
            $table->string('sender')->nullable();
            $table->timestamp('received_at');
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->unique(['user_id', 'message_id']);
        });

        // ---------- Lịch sử và khôi phục ----------

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 50);
            $table->string('auditable_type', 30);
            $table->unsignedBigInteger('auditable_id');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->char('batch_id', 36)->nullable()->index();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['project_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id', 'created_at']);
        });

        // ---------- CHECK (Blueprint chưa có API cho CHECK) ----------

        $oneOwner = '(user_id IS NULL) <> (project_id IS NULL)';
        foreach ([
            'working_hours' => ['end_time > start_time', 'weekday BETWEEN 0 AND 6'],
            'time_blocks' => ['end_at > start_at'],
            'task_dependencies' => ['task_id <> blocked_by_id'],
            'comments' => ['(task_id IS NULL) <> (message_id IS NULL)'],
            'fields' => [$oneOwner],
            'views' => [$oneOwner],
            'pages' => [$oneOwner],
            'tasks' => [
                // BR06: ngày của due_at tính theo múi giờ người dùng nên phép so chính xác nằm ở ứng dụng;
                // CSDL chặn theo cận rộng nhất (UTC+14) để không bao giờ từ chối dữ liệu đúng.
                'start_date IS NULL OR (due_at IS NOT NULL AND start_date <= DATE(DATE_ADD(due_at, INTERVAL 14 HOUR)))',
                'NOT is_milestone OR start_date IS NULL', // BR07
            ],
        ] as $table => $checks) {
            foreach ($checks as $i => $expr) {
                DB::statement("ALTER TABLE {$table} ADD CONSTRAINT {$table}_chk_".($i + 1)." CHECK ({$expr})");
            }
        }
    }

    public function down(): void
    {
        foreach (self::TABLES as $table) {
            Schema::dropIfExists($table);
        }
    }
};
