<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Giờ nào tính vào Actual của budget (BR07.03, 2026-11-30): all | billable | non_billable; dự án cũ là all
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_budgets', fn (Blueprint $table) => $table->string('entries', 12)->default('all')->after('minutes'));
    }

    public function down(): void
    {
        Schema::table('project_budgets', fn (Blueprint $table) => $table->dropColumn('entries'));
    }
};
