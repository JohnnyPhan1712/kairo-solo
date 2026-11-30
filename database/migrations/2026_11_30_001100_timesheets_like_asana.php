<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-30, Timesheets giống Asana (BR07.01, BR07.05): lần ghi có Billing, Description, giờ chung của dự án (General work on project);
// tuần có trạng thái duyệt (submitted = In review, approved, rejected) kèm ghi chú; dòng thêm tay hoặc bỏ khỏi timesheet lưu theo tuần;
// công tắc tự thêm việc tới hạn trong tuần (Prepopulate, mặc định bật).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('time_entries', function (Blueprint $table) {
            $table->boolean('billable')->nullable()->after('spent_on');
            $table->string('description', 500)->nullable()->after('billable');
            $table->boolean('general')->default(false)->after('description');
        });
        Schema::table('timesheet_submissions', function (Blueprint $table) {
            $table->string('status', 10)->default('submitted')->after('week');
            $table->text('note')->nullable()->after('status');
            $table->foreignId('submitted_by')->nullable()->after('note')->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->after('submitted_at')->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            $table->text('review_note')->nullable()->after('reviewed_at');
        });
        Schema::create('timesheet_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week');
            $table->foreignId('project_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained()->cascadeOnDelete();
            $table->boolean('removed')->default(false);
            $table->index(['user_id', 'week']);
        });
        Schema::table('users', fn (Blueprint $table) => $table->boolean('timesheet_prepopulate')->default(true)->after('timesheet_remind_at'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('timesheet_prepopulate'));
        Schema::dropIfExists('timesheet_rows');
        Schema::table('timesheet_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('submitted_by');
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['status', 'note', 'reviewed_at', 'review_note']);
        });
        Schema::table('time_entries', fn (Blueprint $table) => $table->dropColumn(['billable', 'description', 'general']));
    }
};
