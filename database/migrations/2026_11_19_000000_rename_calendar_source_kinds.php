<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// 2026-11-19 (yêu cầu cải tiến): loại nguồn lịch đổi tên theo cách dùng: course → task (mọi sự kiện mới thành việc),
// calendar → event (chỉ là giờ bận, không Convert được).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->string('kind', 10)->default('event')->change());
        DB::table('calendar_sources')->where('kind', 'course')->update(['kind' => 'task']);
        DB::table('calendar_sources')->where('kind', 'calendar')->update(['kind' => 'event']);
    }

    public function down(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->string('kind', 10)->default('calendar')->change());
        DB::table('calendar_sources')->where('kind', 'task')->update(['kind' => 'course']);
        DB::table('calendar_sources')->where('kind', 'event')->update(['kind' => 'calendar']);
    }
};
