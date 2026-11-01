<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\Field;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Tài liệu và Page (UC20, UC21, UC41; BR16, BR38, BR41).
 * Tệp lưu ngoài public/ qua ổ lưu trữ mặc định; xóa mềm giữ tệp 30 ngày trong Trash.
 */
class DocumentService
{
    const MAX_BYTES = 10 * 1024 * 1024; // 10 MB (UC20, BR16)

    const BLOCKED_EXT = [
        'php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'com', 'msi', 'vbs', 'js', 'html', 'htm', 'svg',
    ];

    // Kiểu theo nội dung tệp (finfo): đổi đuôi không lách được (BR16)
    const BLOCKED_MIME = ['image/svg+xml', 'text/html', 'application/xhtml+xml', 'text/javascript', 'application/javascript',
        'text/x-php', 'application/x-php', 'application/x-dosexec', 'application/x-executable', 'text/x-shellscript'];

    // Chỉ các kiểu này mở thẳng trong trình duyệt; kiểu khác luôn tải về
    const INLINE_MIME = ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'];

    public function __construct(private AuditService $audit) {}

    // ---------- Tệp và liên kết (UC20) ----------

    public function upload(Task|Page|Project|User $owner, User $actor, UploadedFile $file): Attachment
    {
        $ext = Str::lower(pathinfo($file->getClientOriginalName(), PATHINFO_EXTENSION) ?: $file->getClientOriginalExtension());
        if (in_array($ext, self::BLOCKED_EXT, true)) {
            $this->fail('file', 'Executable and script files (.php, .exe, .js, .html, .svg...) are not allowed.');
        }
        if ($file->getSize() > self::MAX_BYTES) {
            $this->fail('file', 'Each file can be up to 10 MB.');
        }
        $mime = $file->getMimeType() ?: 'application/octet-stream'; // không tin kiểu do trình duyệt, email khai
        if (in_array($mime, self::BLOCKED_MIME, true)) {
            $this->fail('file', 'Executable and script files (.php, .exe, .js, .html, .svg...) are not allowed.');
        }

        return $owner->attachments()->create([
            'creator_id' => $actor->id,
            'kind' => 'file',
            'name' => mb_substr($file->getClientOriginalName(), 0, 255),
            'path' => $file->store('attachments'),
            'mime_type' => $mime,
            'size' => $file->getSize(),
        ]);
    }

    public function addLink(Task|Page|Project|User $owner, User $actor, string $url, ?string $name = null): Attachment
    {
        $url = trim($url);
        if (! preg_match('/^https?:\/\/\S+$/i', $url) || ! filter_var($url, FILTER_VALIDATE_URL)) {
            $this->fail('url', 'Enter a valid http:// or https:// address.');
        }
        $label = trim((string) $name) ?: (parse_url($url, PHP_URL_HOST) ?: $url);

        return $owner->attachments()->create([
            'creator_id' => $actor->id,
            'kind' => 'link',
            'name' => mb_substr($label, 0, 255),
            'url' => mb_substr($url, 0, 1000),
        ]);
    }

    public function updateAttachment(Attachment $attachment, User $actor, array $data): Attachment
    {
        if (array_key_exists('name', $data) && trim((string) $data['name']) !== '') {
            $attachment->name = mb_substr(trim((string) $data['name']), 0, 255);
        }
        if (array_key_exists('field_values', $data)) {
            $this->setFieldValues($attachment, $actor, $data['field_values'] ?? []);
        }
        $attachment->save();

        return $attachment;
    }

    public function deleteAttachment(Attachment $attachment): string
    {
        return $this->audit->batch(fn () => $attachment->delete());
    }

    // ---------- Page (UC21, BR41) ----------

    public function createPage(Project|User $owner, User $actor, array $data = []): Page
    {
        $page = $owner->pages()->make([
            'creator_id' => $actor->id,
            'title' => mb_substr(trim((string) ($data['title'] ?? '')), 0, 255),
            'icon' => $data['icon'] ?? 'file-text',
            'content' => $data['content'] ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
            'position' => (int) $owner->pages()->max('position') + 1,
        ]);
        if (! empty($data['field_values'])) {
            $this->setFieldValues($page, $actor, $data['field_values']);
        }
        $page->save();

        return $page;
    }

    public function updatePage(Page $page, User $actor, array $data): Page
    {
        if (array_key_exists('title', $data)) {
            $page->title = mb_substr(trim((string) $data['title']), 0, 255);
        }
        if (array_key_exists('icon', $data) && $data['icon']) {
            $page->icon = $data['icon'];
        }
        if (array_key_exists('content', $data)) {
            $page->content = $data['content'];
        }
        if (array_key_exists('content_text', $data) && $data['content_text'] !== null) {
            $page->content_text = $data['content_text'];
        }
        if (array_key_exists('field_values', $data)) {
            $this->setFieldValues($page, $actor, $data['field_values'] ?? []);
        }
        $page->save();

        return $page;
    }

    public function deletePage(Page $page): string
    {
        return $this->audit->batch(function () use ($page) {
            View::where('type', 'page')->whereIn('config->page', [$page->id, (string) $page->id])->delete();
            $page->delete();
        });
    }

    /** BR41: ghi nhận người đang mở sửa page trong Cache (TTL 60 giây), trả tên những thành viên khác đang sửa. */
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
            'at' => $a->created_at?->toIso8601String(),
            'values' => $this->visibleValues($a->field_values, $viewer),
        ];
    }

    public function presentPage(Page $p, User $viewer): array
    {
        $p->loadMissing(['creator:id,name', 'attachments.creator:id,name']);

        return [
            'id' => $p->id,
            'scope' => $p->project_id ? (string) $p->project_id : 'my',
            'title' => $p->title,
            'icon' => $p->icon ?: 'file-text',
            'values' => $this->visibleValues($p->field_values, $viewer),
            'content' => $p->content ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
            'contentText' => $p->content_text ?? '',
            'files' => $p->attachments->map(fn ($a) => $this->presentAttachment($a, $viewer))->values()->all(),
            'createdBy' => $p->creator?->name ?? '',
            'creator_id' => $p->creator_id,
            'createdAt' => $p->created_at?->toIso8601String(),
            'updatedAt' => $p->updated_at?->toIso8601String(),
        ];
    }

    // ---------- Kiểm tra field_values (BR10, BR16) ----------

    private function setFieldValues(Page|Attachment $model, User $user, array $incoming): void
    {
        $set = array_filter($incoming, fn ($v) => $v !== null && $v !== []);
        $projectId = $model->auditProjectId();
        $fields = Field::whereIn('id', array_keys($set))->get()->keyBy('id');

        foreach ($set as $id => $value) {
            $field = $fields[$id] ?? null;
            // BR16: Section và Story points chỉ dành cho việc; tài liệu nhận field tùy biến của dự án hoặc của người dùng
            $allowed = $field && ! $field->system_key
                && (($projectId && $field->project_id === $projectId) || $field->user_id === $user->id);
            $options = array_column($field?->options ?? [], 'id');
            $valid = match ($field?->type) {
                'single_select' => is_string($value) && in_array($value, $options),
                'multi_select' => is_array($value) && ! array_diff($value, $options),
                'number' => is_numeric($value),
                'text' => is_string($value) && mb_strlen($value) <= 1000,
                'date' => is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value),
                default => false,
            };
            if (! $allowed || ! $valid) {
                $this->fail("field_values.$id", 'This field or option no longer exists, or the value is not valid.');
            }
        }

        $values = array_diff_key(array_replace($model->field_values ?? [], $set), array_diff_key($incoming, $set));
        $model->field_values = $values ?: null;
    }

    private function visibleValues(?array $values, User $viewer): object
    {
        if (! $values) {
            return (object) [];
        }
        $visible = Field::whereIn('id', array_keys($values))
            ->where(fn ($q) => $q->whereNotNull('project_id')->orWhere('user_id', $viewer->id))->pluck('id')->all();

        return (object) array_intersect_key($values, array_flip($visible));
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
