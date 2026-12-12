<?php

namespace Tests\Feature\Mcp;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** create_upload_link (2026-12-01, `docs/agent/nghiep-vu/14-mcp.md`): link ký 10 phút, một tệp, kiểm lại quyền lúc tải lên. */
class UploadToolTest extends McpTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
    }

    private function link(array $args, $as = null): string
    {
        return $this->data($this->mcp('create_upload_link', $args, $as), 'url');
    }

    private function upload(string $url, ?UploadedFile $file = null)
    {
        return $this->call('POST', $url, [], [], ['file' => $file ?? UploadedFile::fake()->create('plan.pdf', 20, 'application/pdf')]);
    }

    public function test_a_link_uploads_one_file_to_the_task_and_undo_removes_it(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $task = $this->task('Report', ['project_id' => $team->id]);

        $url = $this->link(['task_id' => $task->id]);
        $res = $this->upload($url)->assertCreated()->assertJsonPath('name', 'plan.pdf');
        $file = Attachment::findOrFail($res->json('attachment_id'));
        $this->assertTrue($file->attachable->is($task));
        $this->assertSame("/attachments/$file->id", $res->json('url'));
        $this->assertSame($this->me->id, $file->creator_id);

        $this->upload($url)->assertStatus(410); // dùng một lần
        $this->data($this->mcp('undo', ['batch_id' => $res->json('batch_id')]));
        $this->assertNull(Attachment::find($file->id));
    }

    public function test_bad_or_old_links_and_lost_permissions_are_refused(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $task = $this->task('Report', ['project_id' => $team->id]);

        $this->mcp('create_upload_link', ['task_id' => $task->id], User::factory()->create())->assertHasErrors(); // ngoài dự án
        $this->upload($this->link(['task_id' => $task->id]).'x')->assertForbidden(); // sửa chữ ký

        $url = $this->link(['task_id' => $task->id]);
        $this->travel(11)->minutes();
        $this->upload($url)->assertForbidden(); // hết hạn
        $this->travelBack();

        $url = $this->link(['task_id' => $task->id], $this->other);
        $team->members()->where('user_id', $this->other->id)->update(['role' => ProjectMember::VIEWER]);
        $this->upload($url)->assertForbidden(); // quyền xét lại lúc tải lên

        $this->upload($this->link(['task_id' => $task->id]), UploadedFile::fake()->create('x.php', 1, 'text/plain'))->assertJsonValidationErrors('file');
        $this->assertSame(0, Attachment::count());
    }

    public function test_a_request_without_a_file_keeps_the_link_and_a_locked_account_is_refused(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);

        $url = $this->link(['project_id' => $team->id]);
        $this->call('POST', $url)->assertJsonValidationErrors('file'); // chưa tiêu link
        $res = $this->upload($url)->assertCreated();
        $this->assertTrue(Attachment::findOrFail($res->json('attachment_id'))->attachable->is($team));

        $url = $this->link(['project_id' => $team->id], $this->other);
        $this->other->forceFill(['is_locked' => true])->save();
        $this->upload($url)->assertForbidden();
    }

    public function test_inline_images_go_into_pages_and_tasks_only(): void
    {
        $page = Page::create(['user_id' => $this->me->id, 'creator_id' => $this->me->id, 'title' => 'Notes']);
        $this->mcp('create_upload_link', ['inline' => true])->assertHasErrors(['Inline images']);

        $this->upload($this->link(['page_id' => $page->id, 'inline' => true]), UploadedFile::fake()->create('a.pdf', 5, 'application/pdf'))->assertStatus(422);
        $res = $this->upload($this->link(['page_id' => $page->id, 'inline' => true]), UploadedFile::fake()->image('shot.png'))->assertCreated();
        $this->assertTrue((bool) Attachment::findOrFail($res->json('attachment_id'))->inline);

        $mine = $this->upload($this->link([]))->assertCreated(); // My files
        $this->assertSame($this->me->id, Attachment::findOrFail($mine->json('attachment_id'))->attachable_id);
    }
}
