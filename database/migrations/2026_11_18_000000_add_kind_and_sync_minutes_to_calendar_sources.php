<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Đợt N1 (rà soát N1, N2): kind thay auto_task (auto_task bật thành course, còn lại calendar); sync_minutes của nguồn cũ là
// 15 như lịch chạy trước đây. Mặc định của nguồn mới theo kind nằm ở CalendarSourceController. Việc .ics đang ở Inbox giữ nguyên.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', function (Blueprint $t) {
            $t->string('kind', 10)->default('calendar')->after('color'); // calendar | course
            $t->unsignedSmallInteger('sync_minutes')->default(15)->after('kind'); // 5 | 15 | 30 | 60
        });
        DB::table('calendar_sources')->where('auto_task', true)->update(['kind' => 'course']);
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->dropColumn('auto_task'));
    }

    public function down(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->boolean('auto_task')->default(false)->after('color'));
        DB::table('calendar_sources')->where('kind', 'course')->update(['auto_task' => true]);
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->dropColumn(['kind', 'sync_minutes']));
    }
};
