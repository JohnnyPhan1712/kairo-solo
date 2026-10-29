<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Support\Facades\DB;

/**
 * Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến.
 */
class ProjectService
{
    // BR35: mẫu cố định trong mã
    const TEMPLATES = [
        'blank' => ['sections' => ['Untitled section'], 'milestones' => []],
        'course' => [
            'sections' => ['To do', 'In progress', 'Review', 'Done'],
            'milestones' => ['Topic approval', 'Midterm demo', 'Report submission', 'Final defense'],
        ],
    ];

    public function __construct(private AuditService $audit) {}

    /**
     * UC17: dự án tôi là thành viên, kèm vai trò, sao, chủ, tiến độ (việc cấp trên không phải mốc) và hạn gần nhất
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
                'owner' => $p->members->firstWhere('role', ProjectMember::OWNER)?->user?->name,
                'members' => $p->members->count(),
                'done' => $work->where('status', Task::DONE)->count(),
                'total' => $work->count(),
                'due' => $all->where('status', '!=', Task::DONE)->whereNotNull('due_at')->min('due_at')?->tz($user->timezone)->toDateString(),
            ];
        })->sortBy([['archived', 'asc'], ['name', 'asc']])->values();
    }

    /** UC15 1a, 1b: đổi tên; lưu trữ là chỉ đọc (BR14), bỏ lưu trữ trở lại như cũ (dấu sao giữ nguyên). */
    public function update(Project $project, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $project->name = trim($data['name']);
        }
        if (array_key_exists('archived', $data)) {
            $project->archived_at = $data['archived'] ? ($project->archived_at ?? now()) : null;
        }
        $project->save();
    }

    /** UC15 1c, BR13: xóa mềm cùng việc, message trong một lô; trả batch_id cho Undo. */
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

    /** UC15: tạo dự án, người tạo là Chủ dự án, kèm field và tab mặc định. */
    public function create(User $owner, string $name, string $template = 'blank'): Project
    {
        $tpl = self::TEMPLATES[$template];

        return DB::transaction(function () use ($owner, $name, $tpl) {
            $project = Project::create(['name' => $name]);
            $project->members()->create(['user_id' => $owner->id, 'role' => ProjectMember::OWNER]);
            $section = $project->fields()->create(Field::section($tpl['sections']));
            $project->fields()->create(Field::storyPoints());
            $project->views()->createMany(View::defaults(View::PROJECT));

            foreach ($tpl['milestones'] as $i => $title) {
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
