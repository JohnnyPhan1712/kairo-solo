<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Planner kiểu Super Productivity (2026-11-07): thời lượng ước tính, ngày định làm (chưa có giờ), ẩn sự kiện bận
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedSmallInteger('estimate_minutes')->nullable()->after('due_at');
            $table->date('planned_on')->nullable()->after('estimate_minutes');
        });
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->timestamp('hidden_at')->nullable(); // đồng bộ lại không ghi đè (không có trong dòng của parse)
        });
    }

    public function down(): void
    {
        Schema::table('tasks', fn (Blueprint $table) => $table->dropColumn(['estimate_minutes', 'planned_on']));
        Schema::table('calendar_events', fn (Blueprint $table) => $table->dropColumn('hidden_at'));
    }
};
