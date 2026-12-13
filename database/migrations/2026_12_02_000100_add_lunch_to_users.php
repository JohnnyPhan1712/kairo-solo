<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BR01.07: giờ nghỉ trưa, chung cho mọi ngày làm; null là tắt
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->time('lunch_from')->nullable();
            $table->time('lunch_to')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['lunch_from', 'lunch_to']));
    }
};
