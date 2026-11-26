<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2026-11-26: Meetings thành view của dự án và My tasks (bỏ trang ở thanh bên). Thêm tab Meetings vào cuối danh sách tab của mọi
 * người dùng, dự án đã có tab (nơi chưa có tab nào dùng bộ tab mặc định của View, đã có meetings). Nơi đã có tab Meetings thì bỏ qua.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['user_id', 'project_id'] as $owner) {
            $other = $owner === 'user_id' ? 'project_id' : 'user_id';
            DB::statement("INSERT INTO views ($owner, $other, name, type, config, position, is_default)
                SELECT $owner, NULL, 'Meetings', 'meetings', NULL, MAX(position) + 1, 0 FROM views
                WHERE $owner IS NOT NULL GROUP BY $owner HAVING SUM(type = 'meetings') = 0");
        }
    }

    public function down(): void
    {
        DB::table('views')->where('type', 'meetings')->delete();
    }
};
