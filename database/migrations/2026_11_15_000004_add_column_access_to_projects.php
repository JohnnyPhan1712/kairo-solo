<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 20 bổ sung (2026-11-15): Field access cho cột có sẵn của việc như Asana (Assignee, Due date):
// { "assignee": { "access": "owner", "editors": [] }, "due": {...} }; không có khóa = mọi thành viên.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->json('column_access')->nullable());
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('column_access'));
    }
};
