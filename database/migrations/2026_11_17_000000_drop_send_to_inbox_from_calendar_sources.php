<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 26: bỏ tùy chọn "Send new events to my Inbox": sự kiện kiểu hạn luôn vào Inbox (BR13.03)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->dropColumn('send_to_inbox'));
    }

    public function down(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->boolean('send_to_inbox')->default(true)->after('color'));
    }
};
