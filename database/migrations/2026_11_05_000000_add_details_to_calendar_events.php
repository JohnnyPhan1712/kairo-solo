<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// UC09.02 (2026-11-05): giữ thêm LOCATION, URL, CATEGORIES (tên môn của Moodle), ORGANIZER, ATTENDEE để Inbox và Schedule hiện đủ
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', function (Blueprint $table) {
            $table->string('location')->nullable()->after('description');
            $table->string('url', 2048)->nullable()->after('location'); // chỉ http/https
            $table->string('categories')->nullable()->after('url');
            $table->string('organizer')->nullable()->after('categories');
            $table->string('attendees', 1000)->nullable()->after('organizer');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_events', fn (Blueprint $table) => $table->dropColumn(['location', 'url', 'categories', 'organizer', 'attendees']));
    }
};
