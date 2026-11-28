<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-11-29, Email forwarding (Q13): địa chỉ chung chỉ nhận ra email chính đã xác nhận. Bản online tắt tự đăng ký, mọi tài
// khoản hiện có do quản trị viên tạo (mật khẩu gửi vào chính email đó) nên coi như đã xác nhận.
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // không biết dòng nào do migration này đánh dấu: để nguyên
    }
};
