<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Đợt 25, như Asana: nhãn Set status của dự án, Due date của cả dự án (Project settings › Project details) và
 * Work days (Scheduling: 'business' T2–T6 thì dời ngày phụ thuộc bỏ qua cuối tuần; 'all' như trước).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('status', 16)->nullable()->after('color');
            $table->date('due_date')->nullable()->after('status');
            $table->string('work_days', 10)->default('all')->after('dependency_shift');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['status', 'due_date', 'work_days']);
        });
    }
};
