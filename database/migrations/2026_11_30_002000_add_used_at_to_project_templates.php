<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// BR03.10: nhãn "Used today" của thẻ mẫu ở Template gallery
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('project_templates', fn (Blueprint $table) => $table->timestamp('used_at')->nullable()->after('content'));
    }

    public function down(): void
    {
        Schema::table('project_templates', fn (Blueprint $table) => $table->dropColumn('used_at'));
    }
};
