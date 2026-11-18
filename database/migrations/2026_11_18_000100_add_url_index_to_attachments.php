<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Rà soát P6: PagePolicy::view() tìm liên kết tới page theo attachments.url. url dài 2048 nên MySQL chỉ đánh chỉ mục 191 ký tự đầu
// (đủ phân biệt "/pages/{id}/view"); SQLite đánh cả cột.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', fn (Blueprint $t) => Schema::getConnection()->getDriverName() === 'mysql'
            ? $t->rawIndex('url(191)', 'attachments_url_index')
            : $t->index('url'));
    }

    public function down(): void
    {
        Schema::table('attachments', fn (Blueprint $t) => $t->dropIndex('attachments_url_index'));
    }
};
