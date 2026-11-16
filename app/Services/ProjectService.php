<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Support\Facades\DB;

/**
 * Module Dự án, bình luận, Messages (UC16–UC20). Phụ trách: Chiến.
 */
class ProjectService
{
    public function __construct(private AuditService $audit, private TemplateService $templates) {}

    /** Menu + Create: dự án chưa lưu trữ tôi là Chủ dự án hoặc Biên tập, kèm thành viên giao việc được (không phải Viewer). */
    public function createChoices(User $user): array
    {
        return $user->projects()->wherePivotIn('role', [ProjectMember::OWNER, ProjectMember::EDITOR])
            ->whereNull('projects.archived_at')->with('members.user:id,name')->orderBy('projects.name')->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'route' => (int) ($p->color ?: $p->id % 6 + 1),
                'role' => $p->pivot->role,
                'people' => $p->members->where('role', '!=', ProjectMember::VIEWER)->filter(fn ($m) => $m->user)
                    ->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user->name])->values()->all(),
            ])->values()->all();
    }

    /**
     * UC18: dự án tôi là thành viên, kèm vai trò, sao, chủ, tiến độ (việc cấp trên không phải mốc) và hạn gần nhất
     * của việc còn mở. Dự án lưu trữ xếp cuối (giao diện sắp xếp tiếp).
     */
    public function listFor(User $user)
    {
        $projects = $user->projects()->with(['members.user:id,name'])->get();
        $tasks = Task::whereIn('project_id', $projects->pluck('id'))->whereNull('parent_id')
            ->get(['id', 'project_id', 'status', 'is_milestone', 'due_at'])->groupBy('project_id');

        return $projects->map(function (Project $p) use ($tasks, $user) {
            $all = ($tasks[$p->id] ?? collect());
            $work = $all->where('is_milestone', false);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'route' => (int) ($p->color ?: $p->id % 6 + 1),
                'role' => $p->pivot->role,
                'starred' => (bool) $p->pivot->starred,
                'archived' => (bool) $p->archived_at,
                'status' => $p->status, // Đợt 25: nhãn Set status
                'due_date' => $p->due_date?->toDateString(), // Đợt 25: hạn của cả dự án (Project settings)
                'owner' => $p->members->firstWhere('role', ProjectMember::OWNER)?->user?->name,
                'members' => $p->members->count(),
                'member_names' => $p->members->map(fn ($m) => $m->user?->name)->filter()->values()->all(),
                'done' => $work->where('status', Task::DONE)->count(),
                'total' => $work->count(),
                'due' => $all->where('status', '!=', Task::DONE)->whereNotNull('due_at')->min('due_at')?->tz($user->timezone)->toDateString(),
            ];
        })->sortBy([['archived', 'asc'], ['name', 'asc']])->values();
    }

    /** UC16 1a, 1b: đổi tên; lưu trữ là chỉ đọc (BR15), bỏ lưu trữ trở lại như cũ (dấu sao giữ nguyên). */
    public function update(Project $project, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $project->name = trim($data['name']);
        }
        if (array_key_exists('dependency_shift', $data)) {
            $project->dependency_shift = $data['dependency_shift']; // Đợt 16
        }
        foreach (['due_date', 'work_days', 'color'] as $key) { // Đợt 25
            if (array_key_exists($key, $data)) {
                $project->$key = $data[$key];
            }
        }
        if (array_key_exists('archived', $data)) {
            $project->archived_at = $data['archived'] ? ($project->archived_at ?? now()) : null;
        }
        $project->save();
    }

    /** UC16 1c, BR14: xóa mềm cùng việc, message trong một lô; trả batch_id cho Undo. */
    public function delete(Project $project): string
    {
        return $this->audit->batch(fn () => $project->delete());
    }

    public function toggleStar(Project $project, User $user): bool
    {
        $member = $project->members()->where('user_id', $user->id)->firstOrFail();
        $member->update(['starred' => ! $member->starred]);

        return $member->starred;
    }

    /**
     * UC16: tạo dự án, người tạo là Chủ dự án. Blank: một section, Story points, tab mặc định; từ mẫu của chính người tạo
     * (2026-11-05, thay BR19): section, field, tab, mốc chưa có hạn theo mẫu. Không giữ liên kết với mẫu.
     */
    public function create(User $owner, string $name, ?ProjectTemplate $template = null): Project
    {
        return DB::transaction(function () use ($owner, $name, $template) {
            $project = Project::create(['name' => $name]);
            $project->members()->create(['user_id' => $owner->id, 'role' => ProjectMember::OWNER]);
            if ($template) {
                [$section, $milestones] = $this->templates->apply($project, $template);
            } else {
                $section = $project->fields()->create(Field::section(['Untitled section']));
                $project->fields()->create(Field::storyPoints());
                $milestones = [];
            }
            // BR11: tab của mẫu luôn có List (lấy từ một dự án thật); mẫu không có tab nào thì dùng tab mặc định
            if (! $project->views()->exists()) {
                $project->views()->createMany(View::defaults(View::PROJECT));
            }

            foreach ($milestones as $i => $title) {
                $project->tasks()->create([
                    'creator_id' => $owner->id,
                    'title' => $title,
                    'status' => Task::TODO,
                    'is_milestone' => true,
                    'position' => $i + 1,
                    'field_values' => [$section->id => $section->options[0]['id']],
                ]);
            }

            return $project;
        });
    }
}
