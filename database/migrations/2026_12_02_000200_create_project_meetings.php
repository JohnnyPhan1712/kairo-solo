<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-12-02, lên lịch họp cho dự án (BR08.11): cuộc họp sắp tới thuộc dự án, tạo bằng Schedule meeting (Kairo ghi sự kiện lên
// Google Calendar của người lên lịch) hoặc Add to project ở Upcoming của My tasks. Lưu bản chụp để mọi thành viên thấy ở Upcoming
// của dự án; uid/recurrence_id khớp calendar_events để lấy giờ mới nhất, Record và bản chép lời Meet tự gắn dự án.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // người lên lịch hoặc gắn vào
            $table->string('uid');
            $table->string('recurrence_id', 32)->default('');
            $table->string('google_event_id')->nullable();
            $table->string('title');
            $table->timestamp('start_at');
            $table->timestamp('end_at');
            $table->string('conference_url', 500)->nullable();
            $table->text('agenda')->nullable(); // Schedule meeting: mở lại hộp Edit
            $table->text('attendees')->nullable();
            $table->text('attendee_emails')->nullable();
            $table->timestamps();
            $table->unique(['project_id', 'uid', 'recurrence_id']);
            $table->index(['project_id', 'end_at']);
            $table->index('uid');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_meetings');
    }
};
