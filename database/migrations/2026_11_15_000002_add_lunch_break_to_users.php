<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 21 (2026-11-15): giờ nghỉ trưa như SP, một khung cho mọi ngày làm việc; null là tắt.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('lunch_start', 5)->nullable();
            $table->string('lunch_end', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['lunch_start', 'lunch_end']));
    }
};
