<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-19: gỡ tính năng giờ nghỉ trưa (người dùng chốt bỏ).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['lunch_start', 'lunch_end']));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('lunch_start', 5)->nullable();
            $table->string('lunch_end', 5)->nullable();
        });
    }
};
