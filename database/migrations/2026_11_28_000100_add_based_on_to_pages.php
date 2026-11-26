<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * MCP 2b: page tạo bằng create_page based_on nhớ page gốc. delete_page chỉ chuyển link của page gốc sang đúng bản mới này,
 * để agent bị lừa không chia sẻ một page bất kỳ qua link cũ (rà soát bảo mật). Không khóa ngoại: page gốc xóa mềm rồi dọn.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('based_on_id')->nullable()->after('category');
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('based_on_id');
        });
    }
};
