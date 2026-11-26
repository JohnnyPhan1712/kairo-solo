<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bước 14 Meeting: email người dự (ATTENDEE mailto) để meeting khớp đúng tài khoản Kairo như Asana. Sự kiện cũ có email ở lần đồng bộ sau.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_events', fn (Blueprint $table) => $table->string('attendee_emails', 2000)->nullable()->after('attendees'));
    }

    public function down(): void
    {
        Schema::table('calendar_events', fn (Blueprint $table) => $table->dropColumn('attendee_emails'));
    }
};
