<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 26 (như Asana): Do not disturb có lịch riêng (khung giờ + ngày nghỉ), email thêm 4 loại
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->boolean('quiet_on')->default(false)->after('notify_paused_until'); // "Do not notify me from … To …"
            $t->time('quiet_from')->default('17:00:00')->after('quiet_on');
            $t->time('quiet_to')->default('09:00:00')->after('quiet_from');
            $t->json('quiet_days')->nullable()->after('quiet_to'); // ngày nghỉ (0 là Chủ nhật)
            $t->boolean('email_assigned')->default(true)->after('notify_unblocked');
            $t->boolean('email_comments')->default(true)->after('email_assigned');
            $t->boolean('email_completed')->default(true)->after('email_comments');
            $t->boolean('weekly_overdue')->default(true)->after('email_completed');
            $t->date('weekly_overdue_sent_on')->nullable()->after('weekly_overdue');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['quiet_on', 'quiet_from', 'quiet_to', 'quiet_days', 'email_assigned', 'email_comments', 'email_completed', 'weekly_overdue', 'weekly_overdue_sent_on']));
    }
};
