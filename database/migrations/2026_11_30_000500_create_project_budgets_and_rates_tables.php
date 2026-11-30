<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-29, quản lý chi phí: budget, đơn giá (BR07.03). Bảng riêng để tiền không đi theo model Project; không ghi nhật ký.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_budgets', function (Blueprint $table) {
            $table->foreignId('project_id')->primary()->constrained()->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->decimal('amount', 15, 2)->nullable();
            $table->char('currency', 3)->default('VND');
            $table->unsignedTinyInteger('alert_percent')->default(80);
            $table->unsignedTinyInteger('alerted')->default(0);
            $table->timestamps();
        });
        Schema::create('project_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->decimal('rate', 12, 2);
            $table->timestamps();
            $table->unique(['project_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_rates');
        Schema::dropIfExists('project_budgets');
    }
};
