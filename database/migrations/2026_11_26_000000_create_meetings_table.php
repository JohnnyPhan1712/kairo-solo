<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-11-26, Meeting (docs/agent/nghiep-vu/11-cuoc-hop.md): một cuộc họp có bản chép lời, biên bản (một Page) và việc AI gợi ý.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // người tạo (người ghi, người kết nối Meet)
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete(); // rỗng: meeting cá nhân
            $table->foreignId('page_id')->nullable()->constrained()->nullOnDelete(); // biên bản, có khi AI viết xong
            $table->foreignId('calendar_event_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source', 10); // meet | recording
            $table->string('external_id')->nullable(); // conferenceRecords/... của Meet
            $table->string('title');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->string('status', 12); // recording | processing | ready | failed
            $table->string('error')->nullable();
            $table->json('attendees')->nullable(); // tên người dự
            $table->json('transcript')->nullable(); // [{ s: người nói, t: giây từ đầu, x: câu }]
            $table->json('suggestions')->nullable(); // việc AI gợi ý chưa xử lý
            $table->timestamp('last_chunk_at')->nullable(); // tự ghi âm: đoạn cuối nhận được
            $table->timestamps();
            $table->unique(['user_id', 'external_id']);
            $table->index(['project_id', 'started_at']);
        });

        DB::statement("ALTER TABLE meetings ADD CONSTRAINT meetings_chk_1 CHECK (source IN ('meet', 'recording'))");
        DB::statement("ALTER TABLE meetings ADD CONSTRAINT meetings_chk_2 CHECK (status IN ('recording', 'processing', 'ready', 'failed'))");
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
