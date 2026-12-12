<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-28, Email forwarding kiểu Asana (docs/agent/ke-hoach/2026-11-28-email-forwarding.md): email phụ chỉ để nhận ra người gửi thư
// tới địa chỉ chung; thư đến ghi lại địa chỉ đã gửi tới (Settings › Inbox address, Recent emails).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_emails', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('email')->unique(); // duy nhất toàn hệ thống, kể cả chưa xác minh (Q9)
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
        Schema::table('inbound_emails', function (Blueprint $table) {
            $table->string('recipient')->nullable()->after('sender');
        });
    }

    public function down(): void
    {
        Schema::table('inbound_emails', fn (Blueprint $table) => $table->dropColumn('recipient'));
        Schema::dropIfExists('user_emails');
    }
};
