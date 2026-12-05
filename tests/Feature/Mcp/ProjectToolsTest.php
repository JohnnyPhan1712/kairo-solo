<?php

namespace Tests\Feature\Mcp;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/** Giai đoạn 2b bước 1–3: dự án, thành viên xác nhận 2 bước, messages, đính kèm, search_objects. */
class ProjectToolsTest extends McpTestCase
{
    public function test_get_and_create_project(): void
    {
        $team = $this->project($this->me, 'Team', $this->other);
        $data = $this->data($this->mcp('get_project', ['project_id' => $team->id]));
        $this->assertSame('owner', $data['project']['role']);
        $this->assertContains($this->other->email, array_column($data['members'], 'email'));
        $this->assertNotEmpty($data['fields']);
        $this->assertNotEmpty($data['tabs']);
        $this->mcp('get_project', ['project_id' => $this->project($this->other, 'Theirs')->id])->assertHasErrors(['Project not found.']);

        $created = $this->data($this->mcp('create_project', ['name' => ' New one ']));
        $this->assertSame('New one', $created['project']['name']);
        $this->assertSame(ProjectMember::OWNER, Project::find($created['project']['id'])->roleOf($this->me));
        $theirs = $this->other->projectTemplates()->create(['name' => 'T', 'content' => []]);
        $this->mcp('create_project', ['name' => 'X', 'template_id' => $theirs->id])->assertHasErrors(['Template not found.']);
    }

    public function test_update_project_settings_status_and_sections_follow_roles(): void
    {
        $team = $this->project($this->other, 'Team', $this->me);

        $this->mcp('update_project', ['project_id' => $team->id, 'name' => 'Renamed'])->assertHasErrors(['Only the project owner']);
        $done = $this->data($this->mcp('update_project', ['project_id' => $team->id, 'status' => 'at_risk', 'add_sections' => ['Review', 'Blocked']]));
        $this->assertSame('at_risk', $team->fresh()->status);
        $this->assertSame([...Field::PROJECT_SECTIONS, 'Review', 'Blocked'], array_column(Field::sectionOf($team)->options, 'name'));
        $this->assertNotEmpty($done['batch_id']);

        // BR03.06: trạng thái là một bài cập nhật, Undo gỡ bài
        $post = $this->data($this->mcp('update_project', ['project_id' => $team->id, 'status' => 'off_track', 'status_text' => 'Late <b>again</b>']));
        $latest = $this->data($this->mcp('get_project', ['project_id' => $team->id]))['status_update'];
        $this->assertSame(['off_track', 'Late <b>again</b>'], [$latest['status'], $latest['text']]);
        $this->mcp('undo', ['batch_id' => $post['batch_id']]);
        $this->assertSame('at_risk', $team->fresh()->status);
        $this->mcp('update_project', ['project_id' => $team->id, 'status' => null])->assertHasErrors();
        $this->mcp('update_project', ['project_id' => $team->id, 'status_text' => 'No label'])->assertHasErrors(); // không có status thì bài không được đăng

        $this->data($this->mcp('update_project', ['project_id' => $team->id, 'name' => 'Renamed', 'archived' => true], $this->other));
        $this->assertSame('Renamed', $team->fresh()->name);
        $this->mcp('update_project', ['project_id' => $team->id, 'status' => 'on_track'])->assertHasErrors(); // lưu trữ: chỉ đọc
    }

    public function test_member_changes_need_confirm(): void
    {
        Mail::fake();
        $team = $this->project($this->me, 'Team', $this->other);
        $known = User::factory()->create(['email' => 'known@example.com']);
        config(['app.registration' => true]);
        $args = ['project_id' => $team->id, 'add_members' => ['emails' => ['known@example.com', 'new@example.com', 'bad', $this->other->email], 'role' => 'editor'],
            'member_roles' => [['user_id' => $this->other->id, 'role' => 'viewer']]];

        $this->mcp('update_project', $args + ['confirm_token' => 'made-up'])->assertHasErrors(['does not match']); // phải xem trước

        $preview = $this->data($this->mcp('update_project', $args));
        $this->assertFalse($preview['changed']);
        // không lộ ai đã có tài khoản: cả hai cùng một danh sách, không có tên
        $this->assertSame(['known@example.com', 'new@example.com'], array_column($preview['preview']['add_or_invite'], 'email'));
        $this->assertArrayNotHasKey('name', $preview['preview']['add_or_invite'][0]);
        $this->assertSame(['bad'], $preview['preview']['invalid_email']);
        $this->assertSame([$this->other->email], $preview['preview']['skipped_already_member_or_invited']);
        $this->assertSame('viewer', $preview['preview']['role_changes'][0]['to']);
        $this->assertNull($team->roleOf($known));
        $this->assertSame(0, $team->invitations()->count());
        $this->assertSame(ProjectMember::EDITOR, $team->members()->where('user_id', $this->other->id)->value('role'));

        $changed = ['add_members' => ['emails' => ['other@example.com'], 'role' => 'editor']] + $args;
        $this->mcp('update_project', $changed + ['confirm_token' => $preview['confirm_token']])->assertHasErrors(['does not match']); // mã gắn với đúng thay đổi
        $preview = $this->data($this->mcp('update_project', $args));
        $done = $this->data($this->mcp('update_project', $args + ['confirm_token' => $preview['confirm_token']]));
        $this->assertTrue($done['changed']);
        $this->mcp('update_project', $args + ['confirm_token' => $preview['confirm_token']])->assertHasErrors(['does not match']); // dùng một lần
        $this->assertSame(ProjectMember::EDITOR, $team->members()->where('user_id', $known->id)->value('role'));
        $this->assertSame(1, $team->invitations()->where('email', 'new@example.com')->count());
        $this->assertSame(ProjectMember::VIEWER, $team->members()->where('user_id', $this->other->id)->value('role'));

        $this->mcp('update_project', ['project_id' => $team->id, 'member_roles' => [['user_id' => $this->me->id, 'role' => 'viewer']]])->assertHasErrors();
        $this->mcp('update_project', ['project_id' => $team->id, 'add_members' => ['emails' => ['x@example.com'], 'role' => 'editor']], $this->other)
            ->assertHasErrors(['Only the project owner']);
        $this->mcp('update_project', ['project_id' => $team->id, 'archived' => true, 'status' => 'at_risk'])->assertHasErrors(['in a call of its own']);
        $this->mcp('update_project', ['project_id' => $team->id, 'add_sections' => ['  ']])->assertHasErrors();
    }

    public function test_messages_links_and_search_objects(): void
    {
        $team = $this->project($this->me, 'Team Alpha', $this->other, ProjectMember::VIEWER);
        $this->project($this->other, 'Alpha secret');
        $task = $this->task('Job', ['project_id' => $team->id]);

        $this->mcp('post_message', ['project_id' => $team->id, 'title' => 'Hi', 'body' => 'x'], $this->other)->assertHasErrors();
        $this->data($this->mcp('post_message', ['project_id' => $team->id, 'title' => 'Weekly', 'body' => 'All good']));
        $this->assertSame('Weekly', $this->data($this->mcp('get_messages', ['project_id' => $team->id], $this->other), 'messages')[0]['title']);

        $this->mcp('add_link', ['task_id' => $task->id, 'url' => 'javascript:alert(1)'])->assertHasErrors();
        $this->mcp('add_link', ['task_id' => $task->id, 'url' => 'https://x.test'], $this->other)->assertHasErrors(['You cannot add']);
        $this->mcp('add_link', ['task_id' => $task->id, 'project_id' => $team->id, 'url' => 'https://x.test'])->assertHasErrors(['Give only one']);
        $this->data($this->mcp('add_link', ['task_id' => $task->id, 'url' => 'https://x.test/doc', 'name' => 'Spec']));
        $this->assertSame('Spec', $this->data($this->mcp('get_attachments', ['task_id' => $task->id], $this->other), 'attachments')[0]['name']);

        $found = $this->data($this->mcp('search_objects', ['query' => 'alpha']));
        $this->assertSame(['Team Alpha'], array_column($found['projects'], 'name')); // dự án của người khác không hiện
        $this->assertSame([], $this->data($this->mcp('search_objects', ['query' => '%', 'types' => ['projects']]), 'projects'));
    }
}
