<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-26, Meeting bước 4: tài khoản Google đã kết nối để Kairo đọc bản chép lời Meet (meetings.space.readonly).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('google_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->text('refresh_token'); // mã hóa (cast encrypted)
            $table->text('access_token')->nullable(); // mã hóa
            $table->timestamp('expires_at')->nullable();
            $table->boolean('needs_reconnect')->default(false); // Google thu hồi hoặc hết hạn quyền: báo người dùng kết nối lại
            $table->timestamp('imported_at')->nullable(); // lần cuối hỏi Meet (bước 5)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('google_connections');
    }
};
