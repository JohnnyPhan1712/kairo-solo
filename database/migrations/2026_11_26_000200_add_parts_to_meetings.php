<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-26, Meeting bước 7: tự ghi âm. Mỗi lần "Ghi tiếp" là một phần ghi (một tệp WebM): [{ start: giây từ lúc bắt đầu meeting, chunks }]
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->json('parts')->nullable()->after('suggestions');
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn('parts');
        });
    }
};
