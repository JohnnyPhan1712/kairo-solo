<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-29: link iCal của lịch kế hoạch (BR13.09 mới). Mã hóa khi lưu (NFR05) nên không unique; tra theo id trong link.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->text('calendar_token')->nullable()->after('inbox_token'));
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('calendar_token'));
    }
};
