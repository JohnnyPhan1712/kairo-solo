<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// 2026-11-22: việc con có thứ tự riêng trong việc cha (kéo đổi chỗ như Asana); việc con cũ chưa có position thì
// lấy theo id để giữ thứ tự tạo như trước
return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')->whereNotNull('parent_id')->whereNull('position')->update(['position' => DB::raw('id')]);
    }

    public function down(): void
    {
        // không đổi lại: thứ tự theo position vẫn đúng với code cũ (code cũ bỏ qua position của việc con)
    }
};
