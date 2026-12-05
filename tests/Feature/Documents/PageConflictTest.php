<?php

namespace Tests\Feature\Documents;

use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BR05.02: lưu page trên bản cũ bị từ chối. */
class PageConflictTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    private Page $page;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Plan', 'content' => $this->doc('one')]);
    }

    private function doc(string $text): array
    {
        return ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]]]];
    }

    private function version(): ?string
    {
        return $this->page->fresh()->version;
    }

    public function test_saving_an_old_version_is_refused_with_the_current_page(): void
    {
        $old = $this->version();
        $this->actingAs($this->editor)->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('two'), 'version' => $old])->assertOk();
        $this->assertNotSame($old, $this->version());

        $this->actingAs($this->owner)->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('three'), 'version' => $old])
            ->assertStatus(409)->assertJsonPath('by', $this->editor->name)->assertJsonPath('page.contentText', 'two')->assertJsonPath('page.version', $this->version());
        $this->patchJson("/pages/{$this->page->id}", ['title' => 'New', 'version' => $old])->assertStatus(409);
        $this->assertSame(['two', 'Plan'], [$this->page->fresh()->content_text, $this->page->fresh()->title]);

        // Ghi đè: gửi lại với bản hiện tại; bản của người kia còn ở History
        $this->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('three'), 'version' => $this->version()])->assertOk();
        $this->assertSame('three', $this->page->fresh()->content_text);
    }

    public function test_icon_width_and_category_never_conflict(): void
    {
        $v = $this->version();
        $this->actingAs($this->owner)->patchJson("/pages/{$this->page->id}", ['wide' => true, 'icon' => 'star', 'version' => 'zzz'])->assertOk()->assertJsonPath('page.version', $v);
    }

    public function test_one_person_typing_never_conflicts_with_their_own_saves(): void
    {
        $v = $this->version();
        foreach (['a', 'ab', 'abc'] as $text) {
            $v = $this->actingAs($this->owner)->patchJson("/pages/{$this->page->id}", ['content' => $this->doc($text), 'version' => $v])->assertOk()->json('page.version');
        }
        // Mất phản hồi: lần lưu mang mã do trình duyệt đặt, lần gửi lại nhận ra bản của chính mình
        $this->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('abcd'), 'version' => $v, 'next_version' => 'aaaabbbbcccc'])->assertOk()->assertJsonPath('page.version', 'aaaabbbbcccc');
        $this->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('abcde'), 'version' => $v, 'next_version' => 'ddddeeeeffff'])->assertStatus(409)->assertJsonPath('page.version', 'aaaabbbbcccc')->assertJsonPath('by', null);
        $this->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('x'), 'version' => $v, 'next_version' => '<script>!!!!'])->assertUnprocessable();
    }

    public function test_restore_changes_the_version_too(): void
    {
        $first = $this->page->versions()->orderBy('id')->firstOrFail();
        $this->actingAs($this->editor)->patchJson("/pages/{$this->page->id}", ['content' => $this->doc('two'), 'version' => $this->version()])->assertOk();
        $v = $this->version();
        $this->actingAs($this->owner)->postJson("/pages/{$this->page->id}/versions/{$first->id}/restore")->assertSuccessful();
        $this->assertNotSame($v, $this->version());
        $this->assertSame('one', $this->page->fresh()->content_text);
    }

    public function test_my_text_can_become_a_new_page_and_editors_learn_the_version(): void
    {
        $this->actingAs($this->editor)->postJson("/pages/{$this->page->id}/duplicate", ['title' => 'Plan (my version)', 'doc' => $this->doc('mine')])->assertCreated()->assertJsonPath('page.contentText', 'mine');
        $this->assertSame('one', $this->page->fresh()->content_text);
        $this->postJson("/pages/{$this->page->id}/editing")->assertOk()->assertJsonPath('version', $this->version());
    }
}
