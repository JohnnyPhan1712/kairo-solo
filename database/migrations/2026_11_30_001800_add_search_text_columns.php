<?php

use App\Support\Html;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// BR03.06 (2026-11-30): chữ thuần của mô tả việc, bình luận, message để trang kết quả tìm kiếm khớp nội dung mà không khớp
// tên thẻ, thuộc tính HTML (như pages.content_text); model ghi lại ở hook saving, ở đây chạy bù cho dữ liệu cũ.
return new class extends Migration
{
    private const COLUMNS = [['tasks', 'description', 'description_text'], ['comments', 'body', 'body_text'], ['messages', 'body', 'body_text']];

    public function up(): void
    {
        foreach (self::COLUMNS as [$table, $from, $to]) { // thêm cột trước, chạy bù sau: lỗi giữa chừng thì chạy lại được
            if (! Schema::hasColumn($table, $to)) {
                Schema::table($table, fn (Blueprint $t) => $t->text($to)->nullable()->after($from));
            }
        }
        foreach (self::COLUMNS as [$table, $from, $to]) {
            DB::table($table)->whereNotNull($from)->select('id', $from)->chunkById(500, function ($rows) use ($table, $from, $to) {
                foreach ($rows as $r) {
                    DB::table($table)->where('id', $r->id)->update([$to => Html::searchText($r->$from)]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::COLUMNS as [$table, , $to]) {
            Schema::table($table, fn (Blueprint $t) => $t->dropColumn($to));
        }
    }
};
