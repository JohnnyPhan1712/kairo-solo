<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bước 15 Meeting: link phòng họp và cờ "là cuộc họp" (có link Meet/Zoom/Teams hoặc có khách mời) để Upcoming chỉ hiện cuộc họp.
// Sự kiện cũ được đánh dấu ở lần đồng bộ sau (tự động theo tần suất của nguồn, hoặc Sync all).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->string('conference_url', 500)->nullable()->after('attendee_emails');
            $table->boolean('is_meeting')->default(false)->after('conference_url');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', fn (Blueprint $table) => $table->dropColumn(['conference_url', 'is_meeting']));
    }
};
