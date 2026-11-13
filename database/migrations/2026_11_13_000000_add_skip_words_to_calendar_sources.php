<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 15 (2026-11-13): "Skip events containing", mỗi dòng một cụm chữ; sự kiện có tiêu đề chứa cụm đó bị bỏ qua khi đồng bộ.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', function (Blueprint $table) {
            $table->text('skip_words')->nullable()->after('send_to_inbox');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_sources', function (Blueprint $table) {
            $table->dropColumn('skip_words');
        });
    }
};
