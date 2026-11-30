<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** BR04.08 (2026-11-30): bản nháp của bài cập nhật trạng thái, mục nổi bật (Highlights) và field ẩn của bài, nhắc thứ Sáu. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('update_id')->nullable()->constrained('status_updates')->cascadeOnDelete(); // đang sửa một bài đã đăng
            $table->string('status', 20);
            $table->string('title')->default('');
            $table->mediumText('body')->nullable();
            $table->json('highlights')->nullable();
            $table->json('fields')->nullable(); // field hiện ở bài: owner, dates
            $table->json('collaborators')->nullable(); // id người cùng soạn
            $table->timestamp('base_at')->nullable(); // edited_at của bài lúc chép, để biết bài đã đổi ở nơi khác
            $table->timestamps();
            $table->unique(['update_id', 'author_id']);
        });
        Schema::table('status_updates', function (Blueprint $table) {
            $table->json('highlights')->nullable()->after('body');
            $table->json('fields')->nullable()->after('highlights');
        });
        Schema::table('project_members', function (Blueprint $table) {
            $table->boolean('status_reminder')->default(false)->after('starred');
            $table->date('status_reminded_on')->nullable()->after('status_reminder');
        });
    }

    public function down(): void
    {
        Schema::table('project_members', fn (Blueprint $table) => $table->dropColumn(['status_reminder', 'status_reminded_on']));
        Schema::table('status_updates', fn (Blueprint $table) => $table->dropColumn(['highlights', 'fields']));
        Schema::dropIfExists('status_drafts');
    }
};
