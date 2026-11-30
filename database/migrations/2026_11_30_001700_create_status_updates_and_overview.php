<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BR110 (2026-11-30): bài cập nhật trạng thái, mô tả dự án, và tab Overview đứng đầu ở dự án đã có tab (nơi chưa có tab nào dùng
 * bộ tab mặc định của View).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('status_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('author_id')->constrained('users');
            $table->string('status', 20);
            $table->string('title');
            $table->text('body')->nullable();
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('projects', fn (Blueprint $table) => $table->text('description')->nullable()->after('status'));

        $projects = DB::table('views')->whereNotNull('project_id')->groupBy('project_id')
            ->havingRaw("SUM(type = 'overview') = 0")->pluck('project_id');
        foreach ($projects->chunk(500) as $ids) {
            DB::table('views')->whereIn('project_id', $ids)->increment('position');
            DB::table('views')->insert($ids->map(fn ($id) => ['project_id' => $id, 'name' => 'Overview', 'type' => 'overview', 'position' => 0, 'is_default' => false])->values()->all());
        }
    }

    public function down(): void
    {
        DB::table('views')->where('type', 'overview')->delete();
        Schema::table('projects', fn (Blueprint $table) => $table->dropColumn('description'));
        Schema::dropIfExists('status_updates');
    }
};
