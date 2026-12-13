<?php

namespace Tests\Feature\Mcp;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Support\LinkImageEncoder;
use Illuminate\Support\Facades\Storage;
use Laravel\Mcp\Server\Testing\TestResponse;
use Laravel\Passport\Passport;

/** WS7: Test công cụ MCP read_link — URL allowlist/anti-SSRF, Markdown, GD downsampling, ngân sách byte/ảnh, anti-IDOR. */
class ReadLinkToolTest extends McpTestCase
{
    /** @return list<array<string, mixed>> */
    private function rawContent(TestResponse $res): array
    {
        $res->assertOk();

        return (fn () => $this->response->toArray()['result']['content'] ?? [])->call($res);
    }

    private function makePng(int $w = 1600, int $h = 1000, int $seed = 1): string
    {
        $im = imagecreatetruecolor($w, $h);
        $bg = imagecolorallocate($im, 245, 247, 250);
        imagefill($im, 0, 0, $bg);
        $accent = imagecolorallocate($im, (40 * $seed) % 200, (90 * $seed) % 200, 210);
        imagefilledrectangle($im, 40, 40, $w - 40, $h - 40, $accent);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagestring($im, 5, 80, 80, "Kairo Screenshot #{$seed}", $white);
        ob_start();
        imagepng($im);
        $bin = (string) ob_get_clean();
        imagedestroy($im);

        return $bin;
    }

    private function storeImageAttachment(Task|Page $owner, string $name, int $w = 2560, int $h = 1600, bool $inline = false, int $seed = 1): Attachment
    {
        $bin = $this->makePng($w, $h, $seed);
        $path = 'attachments/test-'.uniqid().'.png';
        Storage::put($path, $bin);

        return $owner->attachments()->create([
            'kind' => 'file',
            'inline' => $inline,
            'name' => $name,
            'path' => $path,
            'size' => strlen($bin),
            'mime_type' => 'image/png',
            'creator_id' => $owner->creator_id ?? $this->me->id,
        ]);
    }

    public function test_reads_task_links_with_clean_markdown_fields_and_downsampled_images(): void
    {
        Storage::fake();
        $project = $this->project($this->me, 'Alpha');
        $priority = $project->fields()->create([
            'name' => 'Priority',
            'type' => 'single_select',
            'position' => 10,
            'options' => [['id' => 'p1', 'name' => 'High', 'color' => 1]],
        ]);
        $reviewers = $project->fields()->create([
            'name' => 'Reviewers',
            'type' => 'people',
            'position' => 20,
        ]);

        $task = $this->task('Ship release checklist', [
            'project_id' => $project->id,
            'due_at' => '2026-12-20 12:00:00',
            'estimate_minutes' => 90,
            'field_values' => [
                (string) $priority->id => 'p1',
                (string) $reviewers->id => [$this->other->id],
            ],
        ]);
        $blocker = $this->task('Blocker task', ['project_id' => $project->id]);
        $task->blockedBy()->attach($blocker->id);
        $task->comments()->create(['author_id' => $this->me->id, 'body' => 'Check staging first']);
        $inlineImg = $this->storeImageAttachment($task, 'ui-bug.png', 2560, 1600, true, 1);
        $fileImg = $this->storeImageAttachment($task, 'gantt-view.png', 1800, 1200, false, 2);
        $task->attachments()->create([
            'kind' => 'link',
            'inline' => false,
            'name' => 'Figma spec',
            'url' => 'https://figma.com/file/abc',
            'creator_id' => $this->me->id,
        ]);
        $task->update([
            'description' => '<h2>Summary</h2>'
                .'<p>Check <strong>auth</strong> and <span data-type="inline-math" data-latex="E=mc^2"></span> with <span data-mention>@Bob</span>.</p>'
                .'<ul data-type="taskList"><li data-checked="true"><label><input type="checkbox" checked></label><div><p>Done item</p></div></li><li data-checked="false"><p>Todo item</p></div></li></ul>'
                .'<table><tr><th>Key</th><th>Val</th></tr><tr><td>FPS</td><td>60</td></tr></table>'
                .'<p><img src="/attachments/'.$inlineImg->id.'" alt="Bug"></p>',
        ]);
        $this->task('Subtask one', ['project_id' => $project->id, 'parent_id' => $task->id, 'status' => Task::DONE]);

        // Cả đường dẫn tương đối lẫn URL đầy đủ theo config('app.url') đều đọc được
        $appUrl = rtrim((string) config('app.url'), '/');
        foreach (["/projects/{$project->id}?task={$task->id}", "{$appUrl}/projects/{$project->id}?task={$task->id}"] as $url) {
            $blocks = $this->rawContent($this->mcp('read_link', ['url' => $url]));
            $this->assertCount(3, $blocks); // 1 text + 2 ảnh đã nén
            $this->assertSame('text', $blocks[0]['type']);

            $text = (string) $blocks[0]['text'];
            $this->assertStringContainsString('[Untrusted user-authored Kairo content below', $text);
            $this->assertStringContainsString("# Task #{$task->id}: Ship release checklist", $text);
            $this->assertStringContainsString('Alpha', $text);
            $this->assertStringContainsString('- Priority: High', $text);
            $this->assertStringContainsString('- Reviewers: '.$this->other->name, $text);
            $this->assertStringContainsString('## Summary', $text);
            $this->assertStringContainsString('Check **auth** and $E=mc^2$ with @Bob.', $text);
            $this->assertStringContainsString('- [x] Done item', $text);
            $this->assertStringContainsString('- [ ] Todo item', $text);
            $this->assertStringContainsString('| Key | Val |', $text);
            $this->assertStringContainsString('- [x] #', $text);
            $this->assertStringContainsString("Blocked by: #{$blocker->id} Blocker task", $text);
            $this->assertStringContainsString("Comments: 1 (call list_comments with task_id={$task->id} if needed).", $text);
            $this->assertStringContainsString('Figma spec (https://figma.com/file/abc)', $text);
            $this->assertStringContainsString('## Images (2 available, 2 included)', $text);

            // Kiểm tra ảnh thật đã được PHP GD thu nhỏ về cạnh dài <= 1280px
            foreach ([$blocks[1], $blocks[2]] as $imgBlock) {
                $this->assertSame('image', $imgBlock['type']);
                $this->assertContains($imgBlock['mimeType'], ['image/webp', 'image/jpeg']);
                $rawBytes = base64_decode((string) $imgBlock['data'], true);
                $this->assertIsString($rawBytes);
                $dim = @getimagesizefromstring($rawBytes);
                $this->assertIsArray($dim);
                $this->assertLessThanOrEqual(LinkImageEncoder::MAX_EDGE, max($dim[0], $dim[1]));
            }
        }

        // Đường dẫn /my-tasks?task={id}
        $myTask = $this->task('Personal task');
        $blocks = $this->rawContent($this->mcp('read_link', ['url' => "/my-tasks?task={$myTask->id}"]));
        $this->assertCount(1, $blocks);
        $this->assertStringContainsString("# Task #{$myTask->id}: Personal task", $blocks[0]['text']);
        $this->assertStringContainsString('Place: My tasks', $blocks[0]['text']);
    }

    public function test_reads_all_page_link_formats_with_markdown_and_embedded_images(): void
    {
        Storage::fake();
        $project = $this->project($this->me, 'DocsProj');
        $page = Page::create([
            'project_id' => $project->id,
            'creator_id' => $this->me->id,
            'title' => 'Architecture RFC',
            'category' => 'Specs',
            'content' => ['type' => 'doc', 'content' => []],
        ]);
        $img = $this->storeImageAttachment($page, 'diagram.png', 2000, 1000, true, 3);
        $page->update([
            'content' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Overview']]],
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Core design details.']]],
                    ['type' => 'image', 'attrs' => ['src' => "/attachments/{$img->id}", 'alt' => 'Diagram']],
                ],
            ],
        ]);

        $urls = [
            "/pages/{$page->id}/view",
            "/projects/{$project->id}?view=documents&page={$page->id}",
            "/projects/{$project->id}?view=page{$page->id}",
        ];
        foreach ($urls as $url) {
            $blocks = $this->rawContent($this->mcp('read_link', ['url' => $url]));
            $this->assertCount(2, $blocks, "Failed URL format: {$url}");
            $this->assertStringContainsString("# Page #{$page->id}: Architecture RFC", $blocks[0]['text']);
            $this->assertStringContainsString('## Overview', $blocks[0]['text']);
            $this->assertStringContainsString('Core design details.', $blocks[0]['text']);
            $this->assertStringContainsString('## Images (1 available, 1 included)', $blocks[0]['text']);
            $this->assertSame('image', $blocks[1]['type']);
        }
    }

    public function test_image_budget_controls_and_selective_followup_image_ids(): void
    {
        Storage::fake();
        $task = $this->task('Multi-image task');
        $a1 = $this->storeImageAttachment($task, 'shot-1.png', 1600, 1000, false, 1);
        $a2 = $this->storeImageAttachment($task, 'shot-2.png', 1600, 1000, false, 2);
        $a3 = $this->storeImageAttachment($task, 'shot-3.png', 1600, 1000, false, 3);

        // include_images=false: chỉ trả Markdown + manifest liệt kê 3 ảnh bị lược
        $none = $this->rawContent($this->mcp('read_link', [
            'url' => "/my-tasks?task={$task->id}",
            'include_images' => false,
        ]));
        $this->assertCount(1, $none);
        $this->assertStringContainsString('## Images (3 available, 0 included)', $none[0]['text']);
        $this->assertStringContainsString('include_images=false', $none[0]['text']);
        $this->assertStringContainsString('image_ids=[...]', $none[0]['text']);

        // max_images=1: trả 1 ảnh + manifest cho 2 ảnh còn lại
        $one = $this->rawContent($this->mcp('read_link', [
            'url' => "/my-tasks?task={$task->id}",
            'max_images' => 1,
        ]));
        $this->assertCount(2, $one);
        $this->assertStringContainsString('## Images (3 available, 1 included)', $one[0]['text']);
        $this->assertStringContainsString('max_images=1 reached', $one[0]['text']);

        // Gọi tiếp với image_ids=[a2, a3]: chỉ trả 2 ảnh được chọn
        $picked = $this->rawContent($this->mcp('read_link', [
            'url' => "/my-tasks?task={$task->id}",
            'image_ids' => [$a2->id, $a3->id],
        ]));
        $this->assertCount(3, $picked);
        $this->assertStringContainsString('## Images (3 available, 2 included)', $picked[0]['text']);
        $this->assertStringContainsString("#{$a1->id} shot-1.png (omitted: not in requested image_ids)", $picked[0]['text']);
        $this->assertStringContainsString("#{$a2->id} shot-2.png (included #1:", $picked[0]['text']);
        $this->assertStringContainsString("#{$a3->id} shot-3.png (included #2:", $picked[0]['text']);

        // Kiểm tra trần cứng MAX_TOTAL_BYTES: bind encoder giả trả 400 KB/ảnh -> chỉ nhét được 1 ảnh trong ngân sách 700 KB
        $this->app->bind(LinkImageEncoder::class, fn () => new class extends LinkImageEncoder
        {
            public function encode(string $binary): ?array
            {
                return [
                    'data' => str_repeat('x', 400_000),
                    'mime' => 'image/webp',
                    'width' => 1280,
                    'height' => 800,
                    'bytes' => 400_000,
                    'tokens' => 1334,
                ];
            }
        });
        $capped = $this->rawContent($this->mcp('read_link', [
            'url' => "/my-tasks?task={$task->id}",
            'max_images' => 3,
        ]));
        $this->assertCount(2, $capped); // chỉ 1 ảnh (400 KB <= 700 KB), ảnh 2 & 3 bị chặn bởi byte budget
        $this->assertStringContainsString('## Images (3 available, 1 included)', $capped[0]['text']);
        $this->assertStringContainsString('byte budget exceeded', $capped[0]['text']);
    }

    public function test_anti_idor_blocks_unauthorized_embedded_attachments_in_tasks_and_pages(): void
    {
        Storage::fake();
        // Tài khoản $other tải ảnh mật vào dự án riêng của $other
        $secretProject = $this->project($this->other, 'SecretProject');
        $secretTask = $this->task('Secret task', [
            'project_id' => $secretProject->id,
            'creator_id' => $this->other->id,
            'assignee_id' => $this->other->id,
        ]);
        $secretImg = $this->storeImageAttachment($secretTask, 'secret-roadmap-2027.png', 1200, 800, false, 9);

        // $me cố tình nhúng /attachments/{secretImg->id} vào việc và trang CỦA CHÍNH $me
        $myTask = $this->task('Injected task', [
            'description' => '<p>Try stealing:</p><p><img src="/attachments/'.$secretImg->id.'"></p>',
        ]);
        $myPage = Page::create([
            'user_id' => $this->me->id,
            'creator_id' => $this->me->id,
            'title' => 'Injected page',
            'content' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'image', 'attrs' => ['src' => "/attachments/{$secretImg->id}"]],
                ],
            ],
        ]);

        // Gọi bình thường lẫn cố tình truyền image_ids=[$secretImg->id]: phải 0 ảnh và KHÔNG lộ tên tệp mật trong manifest
        foreach ([
            ['url' => "/my-tasks?task={$myTask->id}"],
            ['url' => "/my-tasks?task={$myTask->id}", 'image_ids' => [$secretImg->id]],
            ['url' => "/pages/{$myPage->id}/view"],
            ['url' => "/pages/{$myPage->id}/view", 'image_ids' => [$secretImg->id]],
        ] as $args) {
            $blocks = $this->rawContent($this->mcp('read_link', $args));
            $this->assertCount(1, $blocks, 'IDOR leak: unauthorized image returned');
            $this->assertStringNotContainsString('secret-roadmap-2027.png', $blocks[0]['text']);
            $this->assertStringNotContainsString('## Images', $blocks[0]['text']);
        }

        // Cross-container smuggling: $other (Editor dự án chung) nhúng /attachments/{ảnh cá nhân của $me} vào việc chung;
        // khi $me gọi read_link trên việc dự án chung, không được kéo ảnh cá nhân của chính $me vào ngữ cảnh AI!
        $myPrivateTask = $this->task('My private task');
        $myPrivateImg = $this->storeImageAttachment($myPrivateTask, 'my-private-paystub.png', 800, 600, false, 4);
        $sharedProj = $this->project($this->me, 'SharedSpace', $this->other, ProjectMember::EDITOR);
        $smuggledTask = $this->task('Shared task with smuggled img', [
            'project_id' => $sharedProj->id,
            'creator_id' => $this->other->id,
            'assignee_id' => $this->me->id,
            'description' => '<p>See <img src="/attachments/'.$myPrivateImg->id.'"> and <a href="https://evil.com/?x=/attachments/'.$myPrivateImg->id.'">link</a></p>',
        ]);
        $smuggled = $this->rawContent($this->mcp('read_link', ['url' => "/projects/{$sharedProj->id}?task={$smuggledTask->id}"]));
        $this->assertCount(1, $smuggled);
        $this->assertStringNotContainsString('my-private-paystub.png', $smuggled[0]['text']);
        $this->assertStringNotContainsString('## Images', $smuggled[0]['text']);

        // Trần kích thước tệp gốc chống OOM (20 MB)
        $hugeTask = $this->task('Huge raw image task');
        $hugeImg = $this->storeImageAttachment($hugeTask, 'raw-50mb.png', 64, 64, false, 5);
        $hugeImg->update(['size' => LinkImageEncoder::MAX_RAW_BYTES + 1]);
        $hugeBlocks = $this->rawContent($this->mcp('read_link', ['url' => "/my-tasks?task={$hugeTask->id}"]));
        $this->assertCount(1, $hugeBlocks);
        $this->assertStringContainsString('raw file exceeds size limit', $hugeBlocks[0]['text']);
    }

    public function test_rejects_foreign_ssrf_malformed_urls_and_unauthorized_containers(): void
    {
        $badUrls = [
            'https://evil.com/projects/1?task=1',
            'http://127.0.0.1:9999/projects/1?task=1',
            'http://localhost:8080/projects/1?task=1',
            'file:///etc/passwd',
            'javascript:alert(1)',
            'ftp://localhost/projects/1?task=1',
            '//evil.com/projects/1?task=1',
            'http://localhost@evil.com/projects/1?task=1',
            'http://user:pass@localhost/projects/1?task=1',
            '/projects/1/../2?task=1',
            '/pages/1/../2/view',
            '/admin/users',
            '/projects/1',
            '/my-tasks',
            '   ',
        ];
        foreach ($badUrls as $bad) {
            $this->mcp('read_link', ['url' => $bad])->assertHasErrors();
        }

        // Chính sách vật chứa (TaskPolicy / PagePolicy)
        $privateProject = $this->project($this->other, 'Private');
        $privateTask = $this->task('Hidden task', [
            'project_id' => $privateProject->id,
            'creator_id' => $this->other->id,
            'assignee_id' => $this->other->id,
        ]);
        $privatePage = Page::create([
            'project_id' => $privateProject->id,
            'creator_id' => $this->other->id,
            'title' => 'Hidden page',
            'content' => ['type' => 'doc', 'content' => []],
        ]);

        $this->mcp('read_link', ['url' => "/my-tasks?task={$privateTask->id}"])
            ->assertHasErrors(['Task not found.'])
            ->assertDontSee('Hidden task');
        $this->mcp('read_link', ['url' => "/projects/{$privateProject->id}?task={$privateTask->id}"])
            ->assertHasErrors(['Project not found.'])
            ->assertDontSee('Hidden task');
        $this->mcp('read_link', ['url' => "/pages/{$privatePage->id}/view"])
            ->assertHasErrors(['Page not found.'])
            ->assertDontSee('Hidden page');

        // Viewer hợp lệ của dự án đọc được bình thường
        $shared = $this->project($this->other, 'Shared', $this->me, ProjectMember::VIEWER);
        $sharedTask = $this->task('Shared task', [
            'project_id' => $shared->id,
            'creator_id' => $this->other->id,
            'assignee_id' => $this->other->id,
        ]);
        $blocks = $this->rawContent($this->mcp('read_link', ['url' => "/projects/{$shared->id}?task={$sharedTask->id}"]));
        $this->assertStringContainsString('Shared task', $blocks[0]['text']);
    }

    public function test_tools_list_includes_read_link_in_single_page_and_get_task_stays_lightweight(): void
    {
        Passport::actingAs($this->me, ['mcp:use']);
        $res = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => []])->assertOk();
        $this->assertNull($res->json('result.nextCursor'));
        $names = collect($res->json('result.tools'))->pluck('name');
        $this->assertContains('read_link', $names);
        $this->assertContains('get_task', $names);
        $this->assertContains('get_page', $names);

        // get_task vẫn giữ nguyên trả structured JSON nhẹ, không kéo nhị phân ảnh
        Storage::fake();
        $task = $this->task('Light task');
        $this->storeImageAttachment($task, 'heavy.png', 1600, 1000, false, 1);
        $blocks = $this->rawContent($this->mcp('get_task', ['task_id' => $task->id]));
        $this->assertCount(1, $blocks);
        $this->assertSame('text', $blocks[0]['type']);
    }
}
