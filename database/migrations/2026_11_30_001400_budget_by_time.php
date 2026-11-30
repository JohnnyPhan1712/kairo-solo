<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Budget theo tiền hoặc theo giờ (BR07.03, 2026-11-30): mỗi kiểu giữ số riêng; dự án cũ là tiền
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_budgets', function (Blueprint $table) {
            $table->string('kind', 4)->default('cost')->after('enabled');
            $table->unsignedInteger('minutes')->nullable()->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('project_budgets', fn (Blueprint $table) => $table->dropColumn(['kind', 'minutes']));
    }
};
