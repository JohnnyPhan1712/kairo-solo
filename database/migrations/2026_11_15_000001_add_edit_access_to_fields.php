<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 20 (2026-11-15): Field access của field dự án: all (mọi thành viên sửa được) | owner (chỉ Chủ dự án) | selected (Chủ
// dự án và người trong editor_ids). Khóa cả giá trị lẫn định nghĩa field.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fields', function (Blueprint $table) {
            $table->string('edit_access', 10)->default('all');
            $table->json('editor_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('fields', fn (Blueprint $table) => $table->dropColumn(['edit_access', 'editor_ids']));
    }
};
