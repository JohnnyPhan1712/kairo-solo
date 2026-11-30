<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-30, timesheet (BR07.05): có dòng là tuần đó đã nộp; thu hồi thì xóa dòng.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('timesheet_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('week');
            $table->timestamp('submitted_at');
            $table->unique(['user_id', 'week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('timesheet_submissions');
    }
};
