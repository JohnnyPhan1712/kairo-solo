<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Page;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Đợt 24: @mention trong mô tả việc và nội dung page (như Asana). Khi lưu, ai mới được nhắc (có trong bản mới, không có ở
 * bản cũ) và còn là thành viên dự án thì ghi một dòng mention_logs; email gom "mentioned you" đọc ở DigestService.
 * Việc, page cá nhân không có ai để nhắc.
 */
class MentionService
{
    /** id người được nhắc trong HTML (mô tả việc, bình luận): <span data-mention="12"> */
    public static function inHtml(?string $html): array
    {
        preg_match_all('/data-mention="(\d+)"/', (string) $html, $m);

        return array_values(array_unique(array_map('intval', $m[1])));
    }

    /** id người được nhắc trong nội dung page (JSON của editor): node mention có attrs.id là số */
    public static function inDoc(mixed $doc): array
    {
        $ids = [];
        $walk = function ($n) use (&$walk, &$ids) {
            if (! is_array($n)) {
                return;
            }
            if (($n['type'] ?? null) === 'mention' && ctype_digit((string) ($n['attrs']['id'] ?? ''))) {
                $ids[] = (int) $n['attrs']['id'];
            }
            foreach ($n['content'] ?? [] as $c) {
                $walk($c);
            }
        };
        $walk($doc);

        return array_values(array_unique($ids));
    }

    public function record(Task|Page $on, User $actor, array $before, array $after): void
    {
        $project = $on->project;
        $new = array_diff($after, $before, [$actor->id]);
        if (! $project || ! $new) {
            return;
        }
        $ids = $project->members()->whereIn('user_id', $new)->pluck('user_id');
        if ($on instanceof Task) {
            app(CollaboratorService::class)->follow($on, $ids); // 2026-12-01: người được @ trong mô tả thành collaborator
        }
        DB::table('mention_logs')->insert($ids->map(fn ($id) => [
            'user_id' => $id, 'actor_id' => $actor->id, 'mentionable_type' => $on instanceof Task ? 'task' : 'page',
            'mentionable_id' => $on->id, 'created_at' => now(),
        ])->all());
        // 2026-11-19: @ trong mô tả việc, nội dung page cũng thành dòng @Mentioned trong Inbox
        $data = $on instanceof Task ? [] : ['title' => $on->title ?: 'Untitled page', 'url' => "/projects/{$on->project_id}?view=documents&page={$on->id}"];
        $ids->each(fn ($id) => InboxNotification::send($id, 'mention', $on instanceof Task ? $on : null, $actor->id, $data));
    }
}
