<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Đợt 25, hộp Settings và Out of office như Asana:
 * Profile › About me; Display › ngày đầu tuần (1 = thứ Hai, 0 = Chủ nhật), thời gian toast (null = mặc định), compact,
 * số dòng; Notifications › Pause notifications đến lúc nào, thông báo trình duyệt; Out of office: các khoảng ngày nghỉ
 * và có dừng email khi nghỉ không.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('about')->nullable();
            $table->unsignedTinyInteger('week_start')->default(1);
            $table->unsignedTinyInteger('toast_seconds')->nullable();
            $table->boolean('compact')->default(false);
            $table->boolean('row_numbers')->default(false);
            $table->timestamp('notify_paused_until')->nullable();
            $table->boolean('browser_notify')->default(false);
            $table->boolean('away_pause')->default(true);
        });
        Schema::create('away_ranges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('start_date');
            $table->date('end_date');
            $table->timestamps();
            $table->index(['user_id', 'end_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('away_ranges');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['about', 'week_start', 'toast_seconds', 'compact', 'row_numbers', 'notify_paused_until', 'browser_notify', 'away_pause']);
        });
    }
};
