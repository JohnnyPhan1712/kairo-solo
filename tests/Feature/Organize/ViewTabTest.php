<?php

namespace Tests\Feature\Organize;

use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rà soát L3 (Đợt 18): tab view sửa từng tab một, kèm version; lệch trả 409, không xóa rồi tạo lại cả danh sách. */
class ViewTabTest extends TestCase
{
    use RefreshDatabase;

    private function team(): array
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $editor->id, 'role' => ProjectMember::EDITOR]);

        return [$owner, $editor, $project];
    }

    public function test_two_people_adding_different_tabs_keep_both(): void
    {
        [$owner, $editor, $project] = $this->team();
        $scope = (string) $project->id;
        $version = $this->actingAs($owner)->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'va', 'type' => 'board', 'name' => 'Mine']])
            ->assertOk()->json('version');

        // người kia vẫn cầm danh sách cũ (không có va): thêm không kiểm version
        $this->actingAs($editor)->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'vb', 'type' => 'list', 'name' => 'Theirs'], 'after' => 'list'])
            ->assertOk()->assertJsonPath('tabs.2.id', 'vb');

        $keys = $project->views()->orderBy('position')->get()->map(fn ($v) => $v->config['key'] ?? $v->type)->all();
        $this->assertSame(['overview', 'list', 'vb', 'board', 'timeline', 'calendar', 'dashboard', 'documents', 'messages', 'meetings', 'va'], $keys);
        $this->assertNotSame($version, $this->getJson('/projects/'.$project->id)->json('views.'.$scope.'.version'));
    }

    public function test_a_stale_version_is_refused_with_409(): void
    {
        [$owner, $editor, $project] = $this->team();
        $scope = (string) $project->id;
        $stale = $this->actingAs($editor)->getJson('/projects/'.$project->id)->json('views.'.$scope.'.version');
        $this->assertNotNull($stale);

        $fresh = $this->actingAs($owner)->patchJson('/views/board', ['scope' => $scope, 'name' => 'Kanban', 'version' => $stale])->assertOk()->json('version');

        $this->actingAs($editor)->patchJson('/views/board', ['scope' => $scope, 'name' => 'Cards', 'version' => $stale])->assertStatus(409);
        $this->deleteJson('/views/board', ['scope' => $scope, 'version' => $stale])->assertStatus(409);
        $this->putJson('/views/order', ['scope' => $scope, 'ids' => ['overview', 'board', 'list', 'timeline', 'calendar', 'dashboard', 'documents', 'messages', 'meetings'], 'version' => $stale])->assertStatus(409);
        $this->assertSame('Kanban', $project->views()->where('type', 'board')->sole()->name);

        $this->patchJson('/views/board', ['scope' => $scope, 'name' => 'Cards', 'version' => $fresh])->assertOk()->assertJsonPath('tabs.2.name', 'Cards');
    }

    public function test_each_change_touches_one_tab_and_keeps_the_others_rows(): void
    {
        [$owner, , $project] = $this->team();
        $scope = (string) $project->id;
        $ids = $project->views()->orderBy('position')->pluck('id', 'type');
        $this->actingAs($owner);

        $this->deleteJson('/views/calendar', ['scope' => $scope])->assertOk();
        $this->putJson('/views/order', ['scope' => $scope, 'ids' => ['overview', 'board', 'list', 'timeline', 'dashboard', 'documents', 'messages', 'meetings']])->assertOk();
        $this->patchJson('/views/board', ['scope' => $scope, 'default' => true, 'config' => ['zoom' => 'month']])->assertOk()->assertJsonPath('def', 'board');

        $after = $project->views()->orderBy('position')->get();
        $this->assertSame(['overview', 'board', 'list', 'timeline', 'dashboard', 'documents', 'messages', 'meetings'], $after->pluck('type')->all());
        $this->assertEquals($ids->except('calendar')->sort()->values(), $after->pluck('id')->sort()->values()); // cùng dòng, không tạo lại
        $this->assertSame([true, false], [$after[1]->is_default, $after[2]->is_default]);
        $this->assertSame(['key' => 'board', 'zoom' => 'month'], $after[1]->config);

        // thứ tự phải gồm đúng các tab đang có (thiếu hoặc lạ là danh sách đã cũ)
        $this->putJson('/views/order', ['scope' => $scope, 'ids' => ['board', 'list']])->assertStatus(409);
        // tab mặc định nằm sau tab đầu tiên vẫn đặt được
        $this->patchJson('/views/timeline', ['scope' => $scope, 'default' => true])->assertOk()->assertJsonPath('def', 'timeline');
        $this->patchJson('/views/board', ['scope' => $scope, 'default' => true])->assertOk()->assertJsonPath('def', 'board');
        // xóa tab mặc định thì List đầu tiên thành mặc định
        $this->deleteJson('/views/board', ['scope' => $scope])->assertOk()->assertJsonPath('def', 'list');
    }

    public function test_tab_changes_keep_view_rules_and_permissions(): void
    {
        [$owner, , $project] = $this->team();
        $scope = (string) $project->id;
        $this->actingAs($owner);

        $this->deleteJson('/views/list', ['scope' => $scope])->assertJsonValidationErrors('tabs'); // còn một List
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'm2', 'type' => 'messages', 'name' => 'M']])->assertJsonValidationErrors('tabs');
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'list', 'type' => 'list', 'name' => 'Again']])->assertJsonValidationErrors('tab.id');
        $this->postJson('/views', ['scope' => 'my', 'tab' => ['id' => 't', 'type' => 'timeline', 'name' => 'T']])->assertJsonValidationErrors('tabs');
        $this->patchJson('/views/nope', ['scope' => $scope, 'name' => 'X'])->assertNotFound();

        $viewer = User::factory()->create();
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->actingAs($viewer)->patchJson('/views/list', ['scope' => $scope, 'name' => 'X'])->assertForbidden();
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'v', 'type' => 'board', 'name' => 'B']])->assertForbidden();
    }

    public function test_hidden_groups_and_hide_empty_persist_in_view_config(): void
    {
        [$owner, , $project] = $this->team();
        $scope = (string) $project->id;
        $this->actingAs($owner);

        $this->patchJson('/views/list', [
            'scope' => $scope,
            'config' => ['group' => 'section', 'hideEmpty' => true, 'hiddenGroups' => ['sec-done', 'sec-archive', 'sec-done']],
        ])->assertOk();

        $saved = $project->views()->where('type', 'list')->sole()->config;
        $this->assertTrue($saved['hideEmpty']);
        $this->assertSame(['sec-done', 'sec-archive'], $saved['hiddenGroups']);

        // Khôi phục toàn bộ nhóm ẩn và giữ tương thích tab cũ không gửi hiddenGroups
        $this->patchJson('/views/list', [
            'scope' => $scope,
            'config' => ['group' => 'section', 'hideEmpty' => false, 'hiddenGroups' => []],
        ])->assertOk();
        $this->assertSame([], $project->views()->where('type', 'list')->sole()->config['hiddenGroups']);
    }
}
