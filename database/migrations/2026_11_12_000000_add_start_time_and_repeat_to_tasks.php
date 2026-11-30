<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 9 (2026-11-11): giờ bắt đầu (giờ địa phương như start_date) và việc lặp lại kiểu Asana (BR02.06 sửa).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->time('start_time')->nullable()->after('start_date');
            $table->string('repeat', 32)->nullable()->after('due_at'); // TaskService::REPEAT_RULE
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn(['start_time', 'repeat']);
        });
    }
};
