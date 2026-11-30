<?php

use App\Support\Html;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * 2026-11-30: nội dung message giờ hiện bằng x-html khi mở đầu bằng thẻ khối (như bình luận). Message cũ và bình luận
 * trước Đợt 24 lưu nguyên văn, chưa qua Html::safe, nên lọc một lần; chữ thường không có thẻ giữ nguyên.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['messages', 'comments'] as $table) {
            DB::table($table)->select('id', 'body')->orderBy('id')->chunkById(500, function ($rows) use ($table) {
                foreach ($rows as $row) {
                    $clean = Html::safe($row->body);
                    if ($clean !== $row->body) {
                        DB::table($table)->where('id', $row->id)->update(['body' => $clean]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        // Không khôi phục nội dung chưa lọc
    }
};
