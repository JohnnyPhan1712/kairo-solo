<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2026-11-28: tab Timeline làm theo Gantt của Asana nên đổi tên hiển thị thành Gantt (người dùng yêu cầu). Kiểu vẫn là
 * 'timeline'; chỉ đổi tab còn mang tên mặc định, tab người dùng tự đặt tên giữ nguyên. Không ghi nhật ký (đổi hàng loạt
 * của hệ thống, như migration section mặc định).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('views')->where('type', 'timeline')->where('name', 'Timeline')->update(['name' => 'Gantt']);
    }

    public function down(): void
    {
        // Tab người dùng tự đặt tên "Gantt" cũng về "Timeline": chấp nhận, chỉ để lùi trên máy dev
        DB::table('views')->where('type', 'timeline')->where('name', 'Gantt')->update(['name' => 'Timeline']);
    }
};
