<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Comment;
use App\Models\InboxNotification;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Tài liệu và Page (UC05.01, UC05.02, UC12.02; BR05.01, BR12.07, BR05.02).
 * Tệp lưu ngoài public/ qua ổ lưu trữ mặc định; xóa mềm giữ tệp 30 ngày trong Trash.
 */
class DocumentService
{
    const MAX_BYTES = 100 * 1024 * 1024; // 100 MB như Asana (UC05.01, BR05.01; Đợt 26 nâng từ 10 MB)

    const BLOCKED_EXT = [
        'php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'com', 'msi', 'vbs', 'js', 'html', 'htm', 'svg',
    ];

    // Kiểu theo nội dung tệp (finfo): đổi đuôi không lách được (BR05.01)
    const BLOCKED_MIME = ['image/svg+xml', 'text/html', 'application/xhtml+xml', 'text/javascript', 'application/javascript',
        'text/x-php', 'application/x-php', 'application/x-dosexec', 'application/x-executable', 'text/x-shellscript'];

    // Chỉ các kiểu này mở thẳng trong trình duyệt; kiểu khác luôn tải về
    const INLINE_MIME = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'];

    public function __construct(private AuditService $audit) {}

    // ---------- Tệp và liên kết (UC05.01) ----------

    /** $inline: ảnh chèn vào văn bản (Đợt 23), không hiện ở Attachments, Documents; tệp khác luôn là tệp đính kèm. */
    public function upload(Task|Page|Project|User $owner, User $actor, UploadedFile $file, bool $inline = false): Attachment
    {
        // bỏ dấu chấm, khoảng trắng cuối tên: `x.php.` hay `x.php ` vẫn là .php
        $ext = Str::lower(pathinfo(rtrim($file->getClientOriginalName(), ". \t"), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension());
        if (in_array($ext, self::BLOCKED_EXT, true)) {
            $this->fail('file', 'Executable and script files (.php, .exe, .js, .html, .svg...) are not allowed.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            $this->fail('file', 'Each file can be up to 100 MB.');
        }
        $mime = $file->getMimeType() ?: 'application/octet-stream'; // không tin kiểu do trình duyệt, email khai
        if (in_array($mime, self::BLOCKED_MIME, true)) {
            $this->fail('file', 'Executable and script files (.php, .exe, .js, .html, .svg...) are not allowed.');
        }

        return $this->notify($owner, $actor, $owner->attachments()->create([
            'creator_id' => $actor->id,
            'kind' => 'file',
            'inline' => $inline && str_starts_with($mime, 'image/'),
            'name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $file->store('attachments'),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ]));
    }

    /** 2026-12-01, như Asana: tệp, link mới (không phải ảnh trong văn bản) của việc dự án báo collaborator. */
    private function notify(Task|Page|Project|User $owner, User $actor, Attachment $file): Attachment
    {
        if ($owner instanceof Task && ! $file->inline) {
            foreach (CollaboratorService::recipients($owner, $actor->id) as $id) {
                InboxNotification::send($id, 'attachment', $owner, $actor->id, ['name' => $file->name, 'batch_id' => $this->audit->batchId()]);
            }
        }

        return $file;
    }

    public function addLink(Task|Page|Project|User $owner, User $actor, string $url, ?string $name = null): Attachment
    {
        $url = trim($url);
        if (! preg_match('/^https?:\/\/\S+$/i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->fail('url', 'Enter a valid http:// or https:// address.');
        }
        $label = trim((string) $name) ?: (parse_url($url, PHP_URL_HOST) ?: $url);

        return $this->notify($owner, $actor, $owner->attachments()->create([
            'creator_id' => $actor->id,
            'kind' => 'link',
            'name' => mb_substr($label, 0, 255),
            'url' => mb_substr($url, 0, 1000),
        ]));
    }

    /**
     * Đợt 14: liên kết tới một Page. Gắn là chia sẻ: ai xem được nơi gắn thì đọc được Page (PagePolicy::view);
     * /pages/{id}/view đưa người sửa được về chỗ soạn, người khác xem bản chỉ đọc.
     */
    public function attachPage(Task|Page|Project|User $owner, User $actor, Page $page): Attachment
    {
        return $owner->attachments()->create([
            'creator_id' => $actor->id,
            'kind' => 'link',
            'name' => mb_substr($page->title ?: 'Untitled page', 0, 255),
            'url' => self::pageLink($page),
        ]);
    }

    /** Đường dẫn của liên kết tới Page đã gắn (PagePolicy::view dò theo đường dẫn này). */
    public static function pageLink(Page $page): string
    {
        return "/pages/{$page->id}/view";
    }

    /** Chỗ soạn Page: tab Documents của My tasks hoặc của dự án, mở sẵn Page đó. */
    public function pagePlace(Page $page): string
    {
        return ($page->project_id ? "/projects/{$page->project_id}" : '/my-tasks')."?view=documents&page={$page->id}";
    }

    public function updateAttachment(Attachment $attachment, User $actor, array $data): Attachment
    {
        if (array_key_exists('name', $data) && trim((string) $data['name']) !== '') {
            $attachment->name = mb_substr(trim((string) $data['name']), 0, 255);
        }
        if (array_key_exists('category', $data)) {
            $attachment->category = $this->category($attachment->auditProjectId(), $actor, $data['category']);
        }
        $attachment->save();

        return $attachment;
    }

    /**
     * 2026-11-21, Move to…: tệp/link nằm thẳng ở dự án hoặc My files sang dự án khác (Biên tập trở lên) hoặc My files của
     * mình. Tệp gắn việc/page đi theo việc/page nên không chuyển riêng. Đưa tệp của dự án về My files chỉ người đã thêm nó
     * (không lấy tệp của người khác khỏi nhóm). Category của nơi cũ bỏ. Sửa tệp không ghi nhật ký (như đổi tên, Category),
     * nên Undo ở trình duyệt là chuyển ngược lại rồi đặt lại Category.
     */
    public function moveAttachment(Attachment $attachment, User $actor, string $to): Attachment
    {
        if (! in_array($attachment->attachable_type, ['project', 'user'], true)) {
            $this->fail('to', 'Files attached to a task or a page move with it.');
        }
        $target = $this->moveTarget($to, $actor, $attachment->creator_id);
        if ($attachment->attachable_type === $target->getMorphClass() && $attachment->attachable_id === $target->id) {
            $this->fail('to', 'It is already there.');
        }

        $attachment->update(['attachable_type' => $target->getMorphClass(), 'attachable_id' => $target->id, 'category' => null]);

        return $attachment;
    }

    /**
     * Đích của Move to… (tệp, link, page): "my" là My files của mình (chỉ người đã thêm/tạo, không lấy của nhóm về làm
     * riêng), hoặc id dự án mình là Biên tập trở lên, chưa lưu trữ.
     */
    private function moveTarget(string $to, User $actor, ?int $creatorId): User|Project
    {
        $target = $to === 'my' ? $actor : Project::find((int) $to);
        if (! $target || ($target instanceof Project && ! $target->isEditableBy($actor))) {
            $this->fail('to', 'Pick one of your projects where you can edit.');
        }
        if ($target instanceof User && $creatorId !== $actor->id) {
            $this->fail('to', 'Only the person who added it can move it to their own files.');
        }

        return $target;
    }

    public function deleteAttachment(Attachment $attachment): string
    {
        return $this->audit->batch(fn () => $attachment->delete());
    }

    // ---------- Page (UC05.02, BR05.02) ----------

    public function createPage(Project|User $owner, User $actor, array $data = []): Page
    {
        $page = $owner->pages()->make([
            'creator_id' => $actor->id,
            'title' => mb_substr(trim((string) ($data['title'] ?? '')), 0, 255),
            'icon' => $data['icon'] ?? 'file-text',
            'content' => $data['content'] ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
            'position' => (int) $owner->pages()->max('position') + 1,
        ]);
        $page->save();

        return $page;
    }

    /**
     * BR05.02: có `version` (bản mà người sửa đang cầm) thì đổi title, content trên bản cũ bị từ chối (409 kèm bản hiện tại).
     * `next_version` do trình duyệt đặt cho lần lưu này, nên mất phản hồi thì nó vẫn nhận ra lần lưu của chính mình.
     */
    public function updatePage(Page $page, User $actor, array $data): Page
    {
        return DB::transaction(function () use ($page, $actor, $data) {
            $page->setRawAttributes(Page::lockForUpdate()->findOrFail($page->id)->getAttributes(), true);
            $text = array_key_exists('title', $data) || array_key_exists('content', $data);
            if ($text && array_key_exists('version', $data) && $data['version'] !== $page->version) {
                throw new HttpResponseException($this->pageConflict($page, $actor));
            }
            if ($text && ! empty($data['next_version'])) {
                $page->version = $data['next_version'];
            }

            return $this->writePage($page, $actor, $data);
        });
    }

    /**
     * BR04.06, bình luận gắn chữ của Commenter (không có quyền lưu page): tô luồng $thread lên đoạn chữ từ ký tự from tới to,
     * đếm qua các text node theo thứ tự trong page. Chữ ở đó không còn như người viết thấy thì từ chối (409).
     */
    public function markThread(Page $page, User $actor, string $thread, array $mark): void
    {
        DB::transaction(function () use ($page, $actor, $thread, $mark) {
            $page->setRawAttributes(Page::lockForUpdate()->findOrFail($page->id)->getAttributes(), true);
            // Chỉ tô luồng mới: không thêm đoạn tô vào luồng của người khác
            abort_if(Comment::withTrashed()->where('page_id', $page->id)->where('thread', $thread)->exists()
                || str_contains((string) json_encode($page->content), '"thread":"'.$thread.'"'), 422, 'This thread already exists.');
            $at = 0;
            $seen = '';
            $content = $this->markNode($page->content ?? [], $thread, (int) $mark['from'], (int) $mark['to'], $at, $seen);
            if (Str::trim($seen) === '' || Str::trim($seen) !== Str::trim($mark['text'])) {
                abort(409, 'This page was changed meanwhile. Reload it and select the text again.');
            }
            // Chỉ tô dấu bình luận, không đổi nội dung chữ: bỏ qua tạo mốc Version History
            app(PageVersionService::class)->skip(fn () => $this->writePage($page, $actor, ['content' => $content]));
        });
    }

    private function markNode(array $node, string $thread, int $from, int $to, int &$at, string &$seen): array
    {
        $out = [];
        foreach ($node['content'] ?? [] as $child) {
            if (($child['type'] ?? '') !== 'text') {
                $out[] = $this->markNode($child, $thread, $from, $to, $at, $seen);

                continue;
            }
            $text = (string) $child['text'];
            [$a, $b] = [max($from - $at, 0), min($to - $at, mb_strlen($text))];
            $at += mb_strlen($text);
            // Mã không mang dấu tô được (codeBlock, mark code loại mọi mark khác)
            $plain = ($node['type'] ?? '') === 'codeBlock' || in_array('code', array_column($child['marks'] ?? [], 'type'));
            if ($b <= $a || $plain) {
                $seen .= $b > $a ? mb_substr($text, $a, $b - $a) : '';
                $out[] = $child;

                continue;
            }
            $seen .= mb_substr($text, $a, $b - $a);
            $marked = [...$child['marks'] ?? [], ['type' => 'comment', 'attrs' => ['thread' => $thread]]];
            foreach ([[0, $a, null], [$a, $b, $marked], [$b, mb_strlen($text), null]] as [$i, $j, $marks]) {
                if ($j > $i) {
                    $out[] = ['text' => mb_substr($text, $i, $j - $i)] + ($marks ? ['marks' => $marks] : []) + $child;
                }
            }
        }

        return isset($node['content']) ? ['content' => $out] + $node : $node;
    }

    private function pageConflict(Page $page, User $actor): JsonResponse
    {
        $last = $page->auditLogs()->with('user:id,name')->latest('id')->first();

        return response()->json([
            'message' => 'This page was changed elsewhere, so your text is not saved yet.',
            'page' => $this->presentPage($page, $actor),
            'by' => $last?->user_id === $actor->id ? null : $last?->user?->name,
        ], 409);
    }

    private function writePage(Page $page, User $actor, array $data): Page
    {
        if (array_key_exists('title', $data)) {
            $page->title = mb_substr(trim((string) $data['title']), 0, 255);
        }
        if (array_key_exists('icon', $data) && $data['icon']) {
            $page->icon = $data['icon'];
        }
        if (array_key_exists('content', $data)) {
            app(MentionService::class)->record($page, $actor, MentionService::inDoc($page->content), MentionService::inDoc($data['content'])); // Đợt 24
            $page->content = $data['content'];
        }
        if (array_key_exists('content_text', $data) && $data['content_text'] !== null) {
            $page->content_text = $data['content_text'];
        }
        if (array_key_exists('category', $data)) {
            $page->category = $this->category($page->project_id, $actor, $data['category']);
        }
        if (array_key_exists('wide', $data)) {
            $page->wide = (bool) $data['wide'];
        }
        $page->save();

        return $page;
    }

    /**
     * Đợt 23, Duplicate page như Asana: page mới cùng nơi chứa, tên do người dùng đặt; có nội dung thì chép cả ảnh trong
     * văn bản thành tệp mới (bản sao không phụ thuộc page gốc bị xóa) và đổi link ảnh trong nội dung.
     */
    public function duplicatePage(Page $page, User $actor, string $title, bool $withContent, ?array $content = null): Page
    {
        return DB::transaction(function () use ($page, $actor, $title, $withContent, $content) {
            $copy = $this->createPage($page->project ?? $page->user, $actor, ['title' => $title, 'icon' => $page->icon]);
            $copy->wide = $page->wide;
            $content ??= $withContent ? $page->content : null; // BR05.02: bản đang sửa của người bị xung đột thay cho bản đã lưu
            if ($content) {
                $copy->content = $this->copyInlineImages($page, $copy, $actor, $content);
            }
            $copy->save();

            return $copy;
        });
    }

    /** Ảnh trong văn bản của $from mà $content dùng: chép thành tệp mới của $to và đổi link, để $to không phụ thuộc $from bị xóa. */
    public function copyInlineImages(Page $from, Page $to, User $actor, array $content): array
    {
        $json = json_encode($content);
        foreach ($from->attachments()->where('inline', true)->get() as $a) {
            if (! $a->path || ! str_contains($json, '"\/attachments\/'.$a->id.'"')) {
                continue;
            }
            $path = 'attachments/'.Str::random(40).'.'.pathinfo($a->path, PATHINFO_EXTENSION);
            Storage::copy($a->path, $path);
            $new = $to->attachments()->create(['creator_id' => $actor->id, 'kind' => 'file', 'inline' => true, 'name' => $a->name, 'path' => $path, 'mime_type' => $a->mime_type, 'size' => $a->size]);
            $json = str_replace('"\/attachments\/'.$a->id.'"', '"\/attachments\/'.$new->id.'"', $json);
        }

        return json_decode($json, true);
    }

    // ---------- Category (Đợt 19) ----------

    /**
     * Rà soát L3: thêm một option Category vào dự án hoặc My tasks, khóa dòng chủ nên hai người cùng thêm thì cả hai còn.
     * Trùng tên (không phân biệt hoa thường) thì không thêm, trả option sẵn có.
     */
    public function addCategory(Project|User $owner, string $name, int $color): array
    {
        return DB::transaction(function () use ($owner, $name, $color) {
            $list = $owner::lockForUpdate()->findOrFail($owner->id)->doc_categories ?? []; // bản mới nhất trong CSDL
            $name = trim($name);
            $hit = collect($list)->first(fn ($o) => mb_strtolower($o['name']) === mb_strtolower($name));
            if (! $hit) {
                $list[] = $hit = ['id' => Str::random(8), 'name' => $name, 'color' => $color];
                $owner->forceFill(['doc_categories' => $list])->save();
            }

            return ['options' => $list, 'id' => $hit['id']];
        });
    }

    /**
     * 2026-11-19, Edit field: danh sách đã sửa theo thứ tự mới, rồi option có trong CSDL mà hộp thoại chưa thấy (người khác vừa
     * thêm), trừ option bị xóa ($removed). Tài liệu mang option bị xóa về "No category"; id option là chuỗi ngẫu nhiên riêng từng
     * nơi nên xóa theo id trên mọi tệp, page là đủ.
     */
    public function saveCategories(Project|User $owner, array $options, array $removed): array
    {
        return DB::transaction(function () use ($owner, $options, $removed) {
            $old = $owner::lockForUpdate()->findOrFail($owner->id)->doc_categories ?? [];
            $list = array_map(fn ($o) => ['id' => $o['id'], 'name' => trim($o['name']), 'color' => (int) $o['color']], $options);
            $seen = array_column($list, 'id');
            $list = [...$list, ...array_values(array_filter($old, fn ($o) => ! in_array($o['id'], $seen, true) && ! in_array($o['id'], $removed, true)))];
            $gone = array_diff(array_column($old, 'id'), array_column($list, 'id'));
            if ($gone) {
                Attachment::whereIn('category', $gone)->update(['category' => null]);
                Page::whereIn('category', $gone)->update(['category' => null]);
            }
            $owner->forceFill(['doc_categories' => $list])->save();

            return $list;
        });
    }

    /** id option hợp lệ của nơi chứa tài liệu (dự án, hoặc My tasks của người sửa), null = bỏ phân loại. */
    private function category(?int $projectId, User $actor, ?string $id): ?string
    {
        if ($id === null || $id === '') {
            return null;
        }
        $options = $projectId ? Project::find($projectId)?->doc_categories : $actor->doc_categories;
        if (! in_array($id, array_column($options ?? [], 'id'), true)) {
            $this->fail('category', 'Pick a category of this place.');
        }

        return $id;
    }

    /**
     * 2026-11-21, Move to… của page: sang dự án mình là Biên tập trở lên (chưa lưu trữ) hoặc My files (chỉ người tạo page,
     * không lấy page của nhóm về làm riêng). Ảnh, tệp trong page đi theo (chúng gắn vào page). Bình luận gắn chữ giữ nguyên
     * dữ liệu, ẩn khi page ở My files. Tab ghim ở nơi cũ bị gỡ (như xóa page); liên kết Add page tới page này ở nơi mới thành
     * trùng nên gỡ; Category về trống; về cuối danh sách nơi mới. Một lô nhật ký, dòng "moved" đầu lô để Undo.
     */
    public function movePage(Page $page, User $actor, string $to): string
    {
        $target = $this->moveTarget($to, $actor, $page->creator_id);
        if ($target instanceof Project ? $page->project_id === $target->id : $page->user_id === $actor->id) {
            $this->fail('to', 'It is already there.');
        }
        $keys = ['project_id', 'user_id', 'category', 'position'];
        $old = $page->only($keys);

        return $this->audit->batch(function () use ($page, $target, $keys, $old) {
            $page->forceFill([
                'project_id' => $target instanceof Project ? $target->id : null,
                'user_id' => $target instanceof User ? $target->id : null,
                'category' => null,
                'position' => (int) $target->pages()->max('position') + 1,
            ])->save();
            $this->audit->record($page, 'moved', $old, $page->only($keys), $old['project_id'] ?? $page->project_id);
            View::where('type', 'page')->whereIn('config->page', [$page->id, (string) $page->id])
                ->where($old['project_id'] ? 'project_id' : 'user_id', $old['project_id'] ?? $old['user_id'])->delete();
            if ($target instanceof Project) {
                $target->attachments()->where('kind', 'link')->where('url', self::pageLink($page))->get()->each->delete();
            }
        });
    }

    /**
     * $replacement (MCP 2b, page mới cùng nơi, nơi gọi kiểm): link đính kèm tới page cũ và tab Page chuyển sang page mới
     * thay vì mất. Attachment không tự ghi lần sửa nên ghi tay để Undo trả link về; tab không có nhật ký nên giữ page mới.
     */
    public function deletePage(Page $page, ?Page $replacement = null): string
    {
        return $this->audit->batch(function () use ($page, $replacement) {
            $tabs = View::where('type', 'page')->whereIn('config->page', [$page->id, (string) $page->id]);
            if (! $replacement) {
                $tabs->delete();
            } else {
                $tabs->get()->each(fn (View $v) => $v->update(['config' => ['page' => $replacement->id] + $v->config]));
                Attachment::where('kind', 'link')->where('url', self::pageLink($page))->get()->each(function (Attachment $a) use ($page, $replacement) {
                    $old = $a->only('url', 'name');
                    $named = $a->name === mb_substr($page->title ?: 'Untitled page', 0, 255); // tên tự đặt của link thì giữ
                    $a->update(['url' => self::pageLink($replacement)] + ($named ? ['name' => mb_substr($replacement->title ?: 'Untitled page', 0, 255)] : []));
                    $this->audit->record($a, 'updated', $old, $a->only('url', 'name'));
                });
            }
            $page->delete();
        });
    }

    /** BR05.02: ghi nhận người đang mở sửa page trong Cache (TTL 60 giây), trả tên những thành viên khác đang sửa. */
    public function editing(Page $page, User $actor, bool $stop = false): array
    {
        $key = "page.editing.{$page->id}";
        $now = now()->timestamp;
        $active = array_filter(Cache::get($key, []), fn ($e) => $now - $e['at'] < 60);
        if ($stop) {
            unset($active[$actor->id]);
        } else {
            $active[$actor->id] = ['name' => $actor->name, 'at' => $now];
        }
        Cache::put($key, $active, 60);
        unset($active[$actor->id]);

        return array_values(array_column($active, 'name'));
    }

    // ---------- Dữ liệu cho giao diện ----------

    public function presentAttachment(Attachment $a, User $viewer): array
    {
        $a->loadMissing('creator:id,name');

        return [
            'id' => $a->id,
            'kind' => $a->kind,
            'name' => $a->name,
            'url' => $a->kind === 'file' ? route('attachments.show', $a, false) : $a->url,
            'size' => (int) ($a->size ?? 0),
            'by' => $a->creator?->name ?? '',
            'creator_id' => $a->creator_id,
            'category' => $a->category ?? '',
            'inline' => (bool) $a->inline,
            'at' => $a->created_at?->toIso8601String(),
        ];
    }

    /** P1: số ký tự đoạn trích của page trong danh sách (thẻ Documents). */
    const EXCERPT = 300;

    /** $full false (danh sách trong state, P1): không có nội dung (content null), contentText chỉ là đoạn trích. */
    public function presentPage(Page $p, User $viewer, bool $full = true): array
    {
        $p->loadMissing(['creator:id,name', 'attachments.creator:id,name']);

        return [
            'id' => $p->id,
            'scope' => $p->project_id ? (string) $p->project_id : 'my',
            'title' => $p->title,
            'icon' => $p->icon ?: 'file-text',
            'content' => $full ? ($p->content ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]]) : null,
            'contentText' => $full ? ($p->content_text ?? '') : mb_substr($p->content_text ?? '', 0, self::EXCERPT),
            'files' => $p->attachments->reject->inline->map(fn ($a) => $this->presentAttachment($a, $viewer))->values()->all(),
            'wide' => (bool) $p->wide,
            'version' => $p->version,
            'category' => $p->category ?? '',
            'createdBy' => $p->creator?->name ?? '',
            'creator_id' => $p->creator_id,
            'createdAt' => $p->created_at?->toIso8601String(),
            'updatedAt' => $p->updated_at?->toIso8601String(),
        ];
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
