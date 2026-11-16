<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 26: auto_task (hạn mới vào thẳng My tasks) và only_words (chỉ giữ sự kiện chứa cụm)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('calendar_sources', function (Blueprint $t) {
            $t->boolean('auto_task')->default(false)->after('color');
            $t->text('only_words')->nullable()->after('skip_words');
        });
    }

    public function down(): void
    {
        Schema::table('calendar_sources', fn (Blueprint $t) => $t->dropColumn(['auto_task', 'only_words']));
    }
};
