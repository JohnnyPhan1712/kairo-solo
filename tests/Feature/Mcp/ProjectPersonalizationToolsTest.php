<?php

namespace Tests\Feature\Mcp;

use App\Models\Field;
use App\Models\Page;
use App\Models\ProjectMember;
use App\Models\User;
use Laravel\Passport\Passport;

/** WS8: Test tool MCP cá nhân hóa dự án — create_field, update_field, create_view, update_view, get_project tabs mở rộng. */
class ProjectPersonalizationToolsTest extends McpTestCase
{
    public function test_creates_custom_fields_across_all_six_types_and_supports_undo(): void
    {
        $project = $this->project($this->me, 'CustomFields');

        // 1. single_select
        $single = $this->data($this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'Priority',
            'type' => 'single_select',
            'options' => [
                ['name' => 'High', 'color' => 1],
                ['name' => 'Low', 'color' => 4],
            ],
        ]));
        $this->assertSame('Priority', $single['field']['name']);
        $this->assertSame('single_select', $single['field']['type']);
        $this->assertSame(['High', 'Low'], array_column($single['field']['options'], 'name'));
        $this->assertNotEmpty($single['field']['version']);
        $this->assertNotEmpty($single['batch_id']);

        // 2. multi_select
        $multi = $this->data($this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'Tags',
            'type' => 'multi_select',
            'options' => [['name' => 'Frontend'], ['name' => 'API']],
        ]));
        $this->assertSame('multi_select', $multi['field']['type']);
        $this->assertCount(2, $multi['field']['options']);

        // 3. number kèm format tiền tệ
        $num = $this->data($this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'Budget',
            'type' => 'number',
            'format' => ['kind' => 'currency', 'decimals' => 2, 'currency' => 'USD'],
        ]));
        $this->assertSame(['kind' => 'currency', 'decimals' => 2, 'currency' => 'USD'], $num['field']['format']);

        // 4. text, 5. date, 6. people
        foreach ([['Notes', 'text'], ['Launch date', 'date'], ['Reviewers', 'people']] as [$name, $type]) {
            $res = $this->data($this->mcp('create_field', [
                'project_id' => $project->id,
                'name' => $name,
                'type' => $type,
            ]));
            $this->assertSame($type, $res['field']['type']);
            $this->assertNotEmpty($res['batch_id']);
        }

        // BR04.04: tên trùng trong cùng dự án bị chặn
        $this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'priority',
            'type' => 'text',
        ])->assertHasErrors();

        // Hoàn tác tạo field bằng batch_id
        $this->mcp('undo', ['batch_id' => $num['batch_id']])->assertOk();
        $this->assertNull(Field::find($num['field']['id']));
    }

    public function test_updates_fields_reorders_sections_and_enforces_field_access_locks(): void
    {
        $project = $this->project($this->me, 'FieldsOps', $this->other, ProjectMember::EDITOR);
        $viewer = User::factory()->create();
        $commenter = User::factory()->create();
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $project->members()->create(['user_id' => $commenter->id, 'role' => ProjectMember::COMMENTER]);

        // Tạo field select & number
        $prio = $this->data($this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'Priority',
            'type' => 'single_select',
            'options' => [['name' => 'P1'], ['name' => 'P2']],
        ]))['field'];
        $cost = $this->data($this->mcp('create_field', [
            'project_id' => $project->id,
            'name' => 'Cost',
            'type' => 'number',
            'format' => ['kind' => 'number', 'decimals' => 0],
        ]))['field'];

        // Sửa tên, định dạng số
        $updatedCost = $this->data($this->mcp('update_field', [
            'field_id' => $cost['id'],
            'name' => 'Estimate Cost',
            'format' => ['kind' => 'percent', 'decimals' => 1],
        ]));
        $this->assertSame('Estimate Cost', $updatedCost['field']['name']);
        $this->assertSame(['kind' => 'percent', 'decimals' => 1], $updatedCost['field']['format']);
        $this->assertNotEmpty($updatedCost['batch_id']);

        // Thêm option sau P1 rồi đổi thứ tự section bằng option_order + version
        $added = $this->data($this->mcp('update_field', [
            'field_id' => $prio['id'],
            'add_options' => [['name' => 'P1.5', 'after' => $prio['options'][0]['id']]],
        ]));
        $this->assertSame(['P1', 'P1.5', 'P2'], array_column($added['field']['options'], 'name'));

        // Đổi thứ tự Section hệ thống qua option_order (kiểm optimistic concurrency version)
        $section = Field::sectionOf($project);
        $secIds = array_column($section->options, 'id');
        $reversed = array_reverse($secIds);

        // Version sai -> lỗi xung đột sạch
        $this->mcp('update_field', [
            'field_id' => $section->id,
            'option_order' => $reversed,
            'version' => 'staleversion',
        ])->assertHasErrors();

        // Version đúng -> đổi thứ tự thành công
        $reordered = $this->data($this->mcp('update_field', [
            'field_id' => $section->id,
            'option_order' => $reversed,
            'version' => $section->version(),
        ]));
        $this->assertSame($reversed, array_column($reordered['field']['options'], 'id'));
        $this->assertNotEmpty($reordered['batch_id']);

        // Không được đổi tên field hệ thống Section
        $this->mcp('update_field', ['field_id' => $section->id, 'name' => 'Stage'])->assertHasErrors();

        // Xóa option select đang gắn trên việc -> BR04.04 xóa giá trị trên việc trong cùng lô
        $p1Id = $added['field']['options'][0]['id'];
        $p2Id = $added['field']['options'][2]['id'];
        $task = $this->task('Important', [
            'project_id' => $project->id,
            'field_values' => [(string) $prio['id'] => $p1Id],
        ]);
        $this->data($this->mcp('update_field', [
            'field_id' => $prio['id'],
            'options' => [['id' => $p2Id, 'name' => 'P2']],
        ]));
        $this->assertNull($task->fresh()->field_values[$prio['id']] ?? null);

        // Quyền: Viewer & Commenter không tạo/sửa được field
        foreach ([$viewer, $commenter] as $u) {
            $this->mcp('create_field', ['project_id' => $project->id, 'name' => 'Nope', 'type' => 'text'], $u)->assertHasErrors();
            $this->mcp('update_field', ['field_id' => $prio['id'], 'name' => 'Nope'], $u)->assertHasErrors();
        }

        // Khóa Field access (chỉ Owner): Editor bị chặn, Owner vẫn sửa được
        Field::find($cost['id'])->update(['edit_access' => 'owner']);
        $this->mcp('update_field', ['field_id' => $cost['id'], 'name' => 'Hacked'], $this->other)->assertHasErrors(['You cannot edit this field']);
        $this->data($this->mcp('update_field', ['field_id' => $cost['id'], 'name' => 'Owner Renamed'], $this->me));
        $this->assertSame('Owner Renamed', Field::find($cost['id'])->name);

        // Chặn kết hợp add_options + option_order, và chặn version cũ khi thay options
        $this->mcp('update_field', [
            'field_id' => $section->id,
            'add_options' => [['name' => 'Extra']],
            'option_order' => $reversed,
        ])->assertHasErrors(['only one of options']);
        $this->mcp('update_field', [
            'field_id' => $prio['id'],
            'options' => [['id' => $p2Id, 'name' => 'P2']],
            'version' => 'staleversion',
        ])->assertHasErrors(['changed these options']);

        // Người ngoài dự án không được lộ sự tồn tại của field (BR14.02)
        $outsider = User::factory()->create();
        $this->mcp('update_field', ['field_id' => $cost['id'], 'name' => 'X'], $outsider)->assertHasErrors(['Field not found.']);
    }

    public function test_manages_project_views_and_expands_get_project_tab_summary(): void
    {
        $project = $this->project($this->me, 'ViewsProj', $this->other, ProjectMember::VIEWER);
        $section = Field::sectionOf($project);
        $doneOptId = $section->options[2]['id'];

        // get_project trả tabs mở rộng kèm id, key, name, type, is_default, config và tabs_version
        $proj = $this->data($this->mcp('get_project', ['project_id' => $project->id]));
        $this->assertNotEmpty($proj['tabs_version']);
        $listTab = collect($proj['tabs'])->firstWhere('key', 'list');
        $this->assertNotNull($listTab);
        $this->assertArrayHasKey('id', $listTab);
        $this->assertTrue($listTab['is_default']);
        $this->assertSame('list', $listTab['type']);
        $this->assertArrayHasKey('config', $listTab);

        // create_view: tạo tab List tùy biến với lọc, sort, group, hideEmpty, hiddenGroups và cột List
        $createdList = $this->data($this->mcp('create_view', [
            'project_id' => $project->id,
            'type' => 'list',
            'name' => 'Active Sprint',
            'config' => [
                'quick' => ['open'],
                'sort' => [['key' => 'due', 'dir' => 'asc']],
                'group' => 'section',
                'hideEmpty' => true,
                'hiddenGroups' => [$doneOptId],
                'columns' => [
                    ['key' => 'assignee', 'show' => true],
                    ['key' => 'due', 'show' => true],
                    ['key' => 'estimate', 'show' => true],
                ],
            ],
        ]));
        $sprintKey = $createdList['view']['key'];
        $this->assertSame('Active Sprint', $createdList['view']['name']);
        $this->assertTrue($createdList['view']['config']['hideEmpty']);
        $this->assertSame([$doneOptId], $createdList['view']['config']['hiddenGroups']);
        $this->assertCount(3, $createdList['view']['config']['columns']);

        // update_view: gộp cấu hình mặc định (merge_config=true) giữ nguyên quick/sort, chỉ cập nhật hiddenGroups và đổi tên + đặt mặc định
        $updated = $this->data($this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => $sprintKey,
            'name' => 'Sprint Focus',
            'is_default' => true,
            'config' => [
                'hiddenGroups' => [],
            ],
        ]));
        $this->assertSame('Sprint Focus', $updated['view']['name']);
        $this->assertTrue($updated['view']['is_default']);
        $this->assertSame(['open'], $updated['view']['config']['quick']); // giữ nguyên nhờ merge_config=true
        $this->assertSame([], $updated['view']['config']['hiddenGroups']);

        // Bật/tắt cột Board (board.fields) và Gantt (timeline.columns)
        $boardUp = $this->data($this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => 'board',
            'config' => [
                'board' => [
                    'cardSize' => 'small',
                    'fields' => [
                        ['key' => 'due', 'show' => true],
                        ['key' => 'assignee', 'show' => false],
                    ],
                ],
            ],
        ]));
        $this->assertSame('small', $boardUp['view']['config']['board']['cardSize']);
        $this->assertSame('assignee', $boardUp['view']['config']['board']['fields'][1]['key']);
        $this->assertFalse($boardUp['view']['config']['board']['fields'][1]['show']);

        $ganttUp = $this->data($this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => 'timeline',
            'config' => [
                'zoom' => 'week',
                'timeline' => [
                    'columns' => [
                        ['key' => 'dates', 'show' => true],
                        ['key' => 'duration', 'show' => true],
                        ['key' => 'blockedBy', 'show' => false],
                    ],
                ],
            ],
        ]));
        $this->assertSame('week', $ganttUp['view']['config']['zoom']);
        $this->assertTrue($ganttUp['view']['config']['timeline']['columns'][1]['show']);

        // merge_config=false thay thế hoàn toàn config cũ
        $replaced = $this->data($this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => $sprintKey,
            'merge_config' => false,
            'config' => ['hideEmpty' => false],
        ]));
        $this->assertArrayNotHasKey('quick', $replaced['view']['config']);
        $this->assertFalse($replaced['view']['config']['hideEmpty']);

        // Version sai -> lỗi sạch
        $this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => $sprintKey,
            'name' => 'Conflict',
            'version' => 'wrongversion',
        ])->assertHasErrors();

        // BR04.01: không tạo thêm tab Dashboard thứ hai
        $this->mcp('create_view', [
            'project_id' => $project->id,
            'type' => 'dashboard',
        ])->assertHasErrors(['only one']);

        // Không được tạo tab page rỗng không có config.page hoặc xóa config.page khỏi tab page sẵn có
        $this->mcp('create_view', [
            'project_id' => $project->id,
            'type' => 'page',
        ])->assertHasErrors(['require config.page']);
        $ownPage = Page::create(['project_id' => $project->id, 'creator_id' => $this->me->id, 'title' => 'Pinned', 'content' => ['type' => 'doc', 'content' => []]]);
        $pinnedTab = $this->data($this->mcp('create_view', [
            'project_id' => $project->id,
            'type' => 'page',
            'config' => ['page' => $ownPage->id],
        ]));
        $this->mcp('update_view', [
            'project_id' => $project->id,
            'view_key' => $pinnedTab['view']['key'],
            'config' => ['page' => null],
        ])->assertHasErrors(['require config.page']);

        // Không được ghim page thuộc dự án khác
        $otherProj = $this->project($this->me, 'Other');
        $otherPage = Page::create(['project_id' => $otherProj->id, 'creator_id' => $this->me->id, 'title' => 'Foreign', 'content' => ['type' => 'doc', 'content' => []]]);
        $this->mcp('create_view', [
            'project_id' => $project->id,
            'type' => 'page',
            'config' => ['page' => $otherPage->id],
        ])->assertHasErrors(['must belong to this project']);

        // Viewer không tạo/sửa được view; tab không tồn tại trả lỗi sạch
        $this->mcp('create_view', ['project_id' => $project->id, 'type' => 'list'], $this->other)->assertHasErrors();
        $this->mcp('update_view', ['project_id' => $project->id, 'view_key' => 'list', 'name' => 'X'], $this->other)->assertHasErrors();
        $this->mcp('update_view', ['project_id' => $project->id, 'view_key' => 'nope', 'name' => 'X'])->assertHasErrors(['View not found.']);
    }

    public function test_tools_list_covers_all_personalization_tools_in_one_page(): void
    {
        Passport::actingAs($this->me, ['mcp:use']);
        $res = $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list', 'params' => []])->assertOk();
        $this->assertNull($res->json('result.nextCursor'));
        $names = collect($res->json('result.tools'))->pluck('name');
        foreach (['read_link', 'create_field', 'update_field', 'create_view', 'update_view', 'get_project'] as $expected) {
            $this->assertContains($expected, $names);
        }
    }
}
