<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// 2026-11-27: bỏ Calendar export .ics (UC09.09, UC09.07): Kairo ghi thẳng Due, Planned có giờ lên Google Calendar; link cũ trả 404.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['calendar_token']);
            $table->dropColumn('calendar_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('calendar_token', 64)->nullable()->unique()->after('inbox_token'));
    }
};
