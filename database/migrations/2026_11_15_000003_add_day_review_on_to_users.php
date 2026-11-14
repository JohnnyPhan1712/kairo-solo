<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 22 (2026-11-15): ngày (theo múi giờ Profile) popup bắt đầu ngày đã hiện, để mỗi ngày chỉ hiện một lần.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->date('day_review_on')->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('day_review_on'));
    }
};
