<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 19 (2026-11-15): Category của Documents. Mỗi dự án và mỗi người (My tasks) một danh sách option
// [{ id, name, color }]; page, tệp, link lưu id option của nơi chứa nó.
return new class extends Migration
{
    public function up(): void
    {
        foreach (['projects', 'users'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->json('doc_categories')->nullable());
        }
        foreach (['pages', 'attachments'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->string('category', 20)->nullable());
        }
    }

    public function down(): void
    {
        foreach (['projects', 'users'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('doc_categories'));
        }
        foreach (['pages', 'attachments'] as $t) {
            Schema::table($t, fn (Blueprint $table) => $table->dropColumn('category'));
        }
    }
};
