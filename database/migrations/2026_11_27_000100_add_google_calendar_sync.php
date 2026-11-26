<?php

use App\Services\GoogleService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-11-27, Google Calendar hai chiều: quyền Google đã cấp, cờ ghi lịch, nguồn lịch đọc qua Calendar API (không cần link).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('google_connections', function (Blueprint $table) {
            $table->text('scopes')->nullable()->after('email'); // các scope Google đã cấp, cách nhau bằng dấu cách
            $table->boolean('push_calendar')->default(false)->after('needs_reconnect'); // ghi Due, Planned có giờ lên lịch chính
        });
        // kết nối có trước bước này chỉ xin quyền Meet
        DB::table('google_connections')->update(['scopes' => GoogleService::MEET_SCOPE]);

        Schema::table('calendar_sources', function (Blueprint $table) {
            $table->text('url')->nullable()->change(); // nguồn Google API không có link
            $table->string('google_calendar_id')->nullable()->after('url');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $table) => $table->dropColumn('google_calendar_id'));
        Schema::table('google_connections', fn (Blueprint $table) => $table->dropColumn(['scopes', 'push_calendar']));
    }
};
