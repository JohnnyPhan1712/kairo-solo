<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Đợt 23 bổ sung (2026-11-16), như Asana: ảnh chèn vào văn bản (mô tả việc, Page) không là tệp đính kèm, không hiện ở
// Attachments, Documents (attachments.inline); Page chọn độ rộng Narrow/Wide (pages.wide).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', fn (Blueprint $table) => $table->boolean('inline')->default(false)->after('kind'));
        Schema::table('pages', fn (Blueprint $table) => $table->boolean('wide')->default(false));

        // Ảnh cũ đã chèn vào văn bản: mọi ảnh của page (page chỉ có tệp từ editor), ảnh của việc mà mô tả còn hiện
        DB::table('attachments')->where('attachable_type', 'page')->where('kind', 'file')->where('mime_type', 'like', 'image/%')->update(['inline' => true]);
        DB::table('attachments')->where('attachable_type', 'task')->where('kind', 'file')->where('mime_type', 'like', 'image/%')
            ->orderBy('id')->each(function ($a) {
                $desc = DB::table('tasks')->where('id', $a->attachable_id)->value('description');
                if ($desc && str_contains($desc, '"/attachments/'.$a->id.'"')) {
                    DB::table('attachments')->where('id', $a->id)->update(['inline' => true]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('attachments', fn (Blueprint $table) => $table->dropColumn('inline'));
        Schema::table('pages', fn (Blueprint $table) => $table->dropColumn('wide'));
    }
};
