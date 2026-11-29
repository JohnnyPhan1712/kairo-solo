<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-11-30: Time tracking của My tasks (như Asana: ghi giờ mọi việc mình phụ trách, cả việc riêng nên time_entries.project_id
// được trống); nhắc nộp timesheet theo ngày, giờ mỗi người chọn (ISO: 1 thứ Hai … 7 Chủ nhật; mặc định thứ Sáu 16:00).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('time_tracking')->default(false)->after('timesheet_reminded_on');
            $table->unsignedTinyInteger('timesheet_remind_day')->default(5)->after('timesheet_reminder');
            $table->time('timesheet_remind_at')->default('16:00')->after('timesheet_remind_day');
        });
        Schema::table('time_entries', fn (Blueprint $table) => $table->foreignId('project_id')->nullable()->change());
    }

    public function down(): void
    {
        DB::table('time_entries')->whereNull('project_id')->delete(); // giờ ở việc riêng không có chỗ khi cột bắt buộc lại
        Schema::table('time_entries', fn (Blueprint $table) => $table->foreignId('project_id')->nullable(false)->change());
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['time_tracking', 'timesheet_remind_day', 'timesheet_remind_at']));
    }
};
