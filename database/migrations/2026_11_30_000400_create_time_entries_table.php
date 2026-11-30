<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-29, quản lý chi phí: giờ đã ghi (BR07.01). project_id là dự án của việc lúc ghi và không đổi nữa; việc bị xóa hẳn thì giờ ở lại.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->boolean('time_tracking')->default(false)->after('work_days'));
        Schema::create('time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('minutes');
            $table->date('spent_on');
            $table->timestamps();
            $table->index(['project_id', 'spent_on']);
            $table->index(['user_id', 'spent_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('time_entries');
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('time_tracking'));
    }
};
