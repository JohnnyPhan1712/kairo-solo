<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Đợt 24 (2026-11-16), như Asana:
// - mention_logs: ai được nhắc (@) trong mô tả việc hay page, để email "mentioned you" (bình luận đã có cột mentions).
// - comments của Page gắn vào đoạn chữ: page_id, thread (id luồng, cũng là id của dấu tô trong nội dung page), quote (đoạn
//   chữ lúc bình luận, còn hiện khi chữ đã bị xóa), resolved_at (trên bình luận đầu luồng).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mention_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // người được nhắc
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->string('mentionable_type', 20); // task, page
            $table->unsignedBigInteger('mentionable_id');
            $table->timestamp('created_at')->nullable();
            $table->index(['user_id', 'created_at']);
        });
        Schema::table('comments', function (Blueprint $table) {
            $table->foreignId('page_id')->nullable()->after('message_id')->constrained()->cascadeOnDelete();
            $table->string('thread', 36)->nullable()->after('page_id');
            $table->text('quote')->nullable()->after('thread');
            $table->timestamp('resolved_at')->nullable()->after('edited_at');
            $table->index(['page_id', 'created_at']);
        });
        // Bình luận thuộc đúng một nơi: việc, message hoặc page
        DB::statement('ALTER TABLE comments DROP CHECK comments_chk_1');
        DB::statement('ALTER TABLE comments ADD CONSTRAINT comments_chk_1 CHECK ((task_id IS NOT NULL) + (message_id IS NOT NULL) + (page_id IS NOT NULL) = 1)');
    }

    public function down(): void
    {
        DB::table('comments')->whereNotNull('page_id')->delete();
        DB::statement('ALTER TABLE comments DROP CHECK comments_chk_1');
        DB::statement('ALTER TABLE comments ADD CONSTRAINT comments_chk_1 CHECK ((task_id IS NULL) <> (message_id IS NULL))');
        Schema::table('comments', function (Blueprint $table) {
            $table->dropForeign(['page_id']);
            $table->dropIndex(['page_id', 'created_at']);
            $table->dropColumn(['page_id', 'thread', 'quote', 'resolved_at']);
        });
        Schema::dropIfExists('mention_logs');
    }
};
