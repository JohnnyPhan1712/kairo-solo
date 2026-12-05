<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * BR03.06 (2026-11-30): bài cập nhật trạng thái, mô tả dự án, và tab Overview đứng đầu ở dự án đã có tab (nơi chưa có tab nào dùng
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
            $table->mediumText('body')->nullable(); // 60000 ký tự tiếng Việt vượt 64 KB của text
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::table('projects', fn (Blueprint $table) => $table->mediumText('description')->nullable()->after('status'));

        // Dự án đã có nhãn (Set status cũ) có một bài để hộp Status of X không trống và bài sau không xóa mất nhãn
        $owners = DB::table('project_members')->where('role', 'owner')->pluck('user_id', 'project_id');
        DB::table('projects')->whereNotNull('status')->orderBy('id')->each(function ($p) use ($owners) {
            isset($owners[$p->id]) && DB::table('status_updates')->insert(['project_id' => $p->id, 'author_id' => $owners[$p->id], 'status' => $p->status,
                'title' => $p->name.' - '.date('M j', strtotime($p->updated_at ?? 'now')), 'created_at' => $p->updated_at, 'updated_at' => $p->updated_at]);
        });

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
