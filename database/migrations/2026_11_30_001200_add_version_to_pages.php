<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BR05.02 (2026-11-30): mã phiên bản của tiêu đề + nội dung page; trống là page chưa đổi từ khi có cột này
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->string('version', 12)->nullable()->after('content_text'));
    }

    public function down(): void
    {
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('version'));
    }
};
