<?php

namespace Tests\Feature\Organize;

use App\Models\User;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use App\Support\Embed;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Đợt 19: tab Embed của dự án, chỉ nhúng nguồn cho phép. */
class EmbedTabTest extends TestCase
{
    use RefreshDatabase;

    public static function links(): array
    {
        return [
            ['https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
            ['https://youtu.be/dQw4w9WgXcQ', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
            ['https://vimeo.com/76979871', 'https://player.vimeo.com/video/76979871'],
            ['https://docs.google.com/document/d/abc_DEF-1/edit?usp=sharing', 'https://docs.google.com/document/d/abc_DEF-1/preview'],
            ['https://docs.google.com/spreadsheets/d/x1/edit#gid=0', 'https://docs.google.com/spreadsheets/d/x1/preview'],
            ['https://docs.google.com/presentation/d/x2/edit', 'https://docs.google.com/presentation/d/x2/preview'],
            ['https://www.figma.com/design/AbC/My-file', 'https://www.figma.com/embed?embed_host=kairo&url=https%3A%2F%2Fwww.figma.com%2Fdesign%2FAbC%2FMy-file'],
            ['https://www.canva.com/design/DAF1/abc/edit', 'https://www.canva.com/design/DAF1/abc/view?embed'],
            ['https://www.loom.com/share/0123abcd', 'https://www.loom.com/embed/0123abcd'],
            ['https://www.tldraw.com/f/aB3_-x?d=v0.0.1200.800.page', 'https://www.tldraw.com/f/aB3_-x?embed=1'],
            ['https://tldraw.com/f/aB3/', 'https://www.tldraw.com/f/aB3?embed=1'],
            ['https://tldraw.com.evil.test/f/aB3', null],
            ['https://www.tldraw.com/', null], // bảng nháp riêng từng máy, không chia sẻ được
            ['https://www.tldraw.com/f/aB3/history', null],
            // không thuộc danh sách hoặc không phải https: không nhúng
            ['http://www.youtube.com/watch?v=dQw4w9WgXcQ', null],
            ['https://example.com/abc', null],
            ['https://youtube.com.evil.test/watch?v=x', null],
            ['https://user@www.youtube.com/watch?v=x', null],
            ['javascript:alert(1)', null],
            ['https://www.youtube.com/watch?v=<x>', null],
        ];
    }

    #[DataProvider('links')]
    public function test_only_listed_sources_become_embed_links(string $url, ?string $src): void
    {
        $this->assertSame($src, Embed::src($url));
    }

    public function test_embed_tab_keeps_its_link_and_shows_the_embed_link(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $embed = ['id' => 'v1', 'type' => 'embed', 'name' => 'Lecture', 'config' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'src' => 'https://evil.test']];

        $this->actingAs($owner)->postJson('/embeds/check', ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertOk()->assertJson(['src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ']);
        $this->postJson('/embeds/check', ['url' => 'https://example.com'])->assertJsonValidationErrors('url');

        $this->postJson('/views', ['scope' => (string) $project->id, 'tab' => $embed])->assertOk();
        $tab = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs']->last();
        $this->assertSame('globe', $tab['icon']);
        // src do máy chủ tính, không lấy của trình duyệt
        $this->assertSame(['url' => 'https://youtu.be/dQw4w9WgXcQ', 'src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'], $tab['config']);

        $this->patchJson('/views/v1', ['scope' => (string) $project->id, 'config' => ['url' => 'https://example.com']])->assertJsonValidationErrors('tabs');
        $this->postJson('/views', ['scope' => 'my', 'tab' => $embed])->assertJsonValidationErrors('tabs'); // chỉ ở dự án

        // tab không phải Embed không giữ url
        $this->patchJson('/views/list', ['scope' => (string) $project->id, 'config' => ['url' => 'https://youtu.be/x']])->assertOk();
        $this->assertArrayNotHasKey('url', (array) app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][0]['config']);
    }
}
