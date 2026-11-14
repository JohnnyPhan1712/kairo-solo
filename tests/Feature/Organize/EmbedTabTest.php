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
        $list = ['id' => 'list', 'type' => 'list', 'name' => 'List'];
        $embed = ['id' => 'v1', 'type' => 'embed', 'name' => 'Lecture', 'config' => ['url' => 'https://youtu.be/dQw4w9WgXcQ', 'src' => 'https://evil.test']];

        $this->actingAs($owner)->postJson('/embeds/check', ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertOk()->assertJson(['src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ']);
        $this->postJson('/embeds/check', ['url' => 'https://example.com'])->assertJsonValidationErrors('url');

        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => [$list, $embed]])->assertNoContent();
        $tab = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][1];
        $this->assertSame('globe', $tab['icon']);
        // src do máy chủ tính, không lấy của trình duyệt
        $this->assertSame(['url' => 'https://youtu.be/dQw4w9WgXcQ', 'src' => 'https://www.youtube.com/embed/dQw4w9WgXcQ'], $tab['config']);

        $bad = ['config' => ['url' => 'https://example.com']] + $embed;
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => [$list, $bad]])->assertJsonValidationErrors('tabs');
        $this->putJson('/views', ['scope' => 'my', 'tabs' => [$list, $embed]])->assertJsonValidationErrors('tabs'); // chỉ ở dự án

        // tab không phải Embed không giữ url
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => [['config' => ['url' => 'https://youtu.be/x']] + $list]])->assertNoContent();
        $this->assertArrayNotHasKey('url', (array) app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][0]['config']);
    }
}
