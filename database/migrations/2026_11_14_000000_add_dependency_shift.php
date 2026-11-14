<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Đợt 16 (2026-11-14): dời theo phụ thuộc như Asana (none | maintain | consume, theo dự án) và email khi việc mình chờ đã xong.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('dependency_shift', 16)->default('none');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_unblocked')->default(true)->after('mention_digest');
        });
    }

    public function down(): void
    {
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('dependency_shift'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notify_unblocked'));
    }
};
