<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-19: Due date reminders thêm mốc "7 days before", bỏ "When overdue" (việc quá hạn đã có email Weekly overdue tasks)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('remind_week_before')->default(true)->after('remind_at_due');
            $t->dropColumn('remind_overdue');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('remind_overdue')->default(true)->after('remind_at_due');
            $t->dropColumn('remind_week_before');
        });
    }
};
