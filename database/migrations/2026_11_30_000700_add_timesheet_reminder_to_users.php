<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-30, nhắc nộp timesheet (BR07.05): công tắc và thứ Hai của tuần đã nhắc.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('timesheet_reminder')->default(true)->after('notify_unblocked');
            $table->date('timesheet_reminded_on')->nullable()->after('timesheet_reminder');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['timesheet_reminder', 'timesheet_reminded_on']));
    }
};
