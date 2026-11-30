<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-30, đồng hồ ghi giờ (BR07.02): mỗi người tối đa một dòng, có dòng là đang chạy; dừng thì ghi vào time_entries và xóa dòng.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timers', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->timestamp('started_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timers');
    }
};
