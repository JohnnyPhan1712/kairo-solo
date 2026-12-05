<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->constrained('pages')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 255)->default('');
            $table->json('content')->nullable();
            $table->timestamp('saved_at');
            $table->timestamp('created_at');

            $table->index(['page_id', 'id']);
        });

        // Chép lịch sử phiên bản cũ của các page hiện có từ audit_logs (nếu có) để deploy không mất lịch sử
        DB::table('pages')->orderBy('id')->chunkById(100, function ($pages) {
            $pageIds = $pages->pluck('id')->all();
            $logsByPage = DB::table('audit_logs')
                ->where('auditable_type', 'page')
                ->whereIn('auditable_id', $pageIds)
                ->whereIn('action', ['created', 'updated'])
                ->orderBy('id')
                ->get(['id', 'auditable_id', 'user_id', 'action', 'new_values', 'created_at'])
                ->groupBy('auditable_id');

            $batch = [];
            foreach ($pages as $page) {
                $logs = $logsByPage->get($page->id, collect());
                $rows = [];
                foreach ($logs as $log) {
                    $new = json_decode((string) $log->new_values, true);
                    if (! is_array($new) || (! array_key_exists('title', $new) && ! array_key_exists('content', $new))) {
                        continue;
                    }
                    $title = mb_substr((string) ($new['title'] ?? $page->title ?? ''), 0, 255);
                    $content = array_key_exists('content', $new) ? json_encode($new['content']) : null;
                    $at = $log->created_at;

                    // Gộp mốc tạo trang rỗng ngay trước lần sửa đầu cùng tác giả trong 30 phút
                    $prev = $rows ? $rows[count($rows) - 1] : null;
                    if ($prev !== null
                        && $prev['user_id'] !== null
                        && $prev['user_id'] === $log->user_id
                        && strtotime($at) - strtotime($prev['created_at']) <= 30 * 60) {
                        $rows[count($rows) - 1]['title'] = $title;
                        $rows[count($rows) - 1]['content'] = $content;
                        $rows[count($rows) - 1]['saved_at'] = $at;
                    } else {
                        $rows[] = [
                            'page_id' => $page->id,
                            'user_id' => $log->user_id,
                            'title' => $title,
                            'content' => $content,
                            'saved_at' => $at,
                            'created_at' => $at,
                        ];
                    }
                }

                // Bảo đảm mọi page đều có ít nhất 1 phiên bản phản ánh trạng thái hiện tại
                if (! $rows) {
                    $at = $page->updated_at ?? $page->created_at ?? now();
                    $rows[] = [
                        'page_id' => $page->id,
                        'user_id' => $page->creator_id,
                        'title' => mb_substr((string) ($page->title ?? ''), 0, 255),
                        'content' => $page->content,
                        'saved_at' => $at,
                        'created_at' => $at,
                    ];
                }

                foreach ($rows as $row) {
                    $batch[] = $row;
                    if (count($batch) >= 100) {
                        DB::table('page_versions')->insert($batch);
                        $batch = [];
                    }
                }
            }

            if ($batch) {
                DB::table('page_versions')->insert($batch);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_versions');
    }
};
