<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use App\Support\TaskDates;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Module Dự án, bình luận, Messages (UC04.01–UC04.03, UC04.07–UC04.08). Phụ trách: Chiến.
 */
class ProjectService
{
    public function __construct(private AuditService $audit, private TemplateService $templates) {}

    /** Menu + Create: dự án chưa lưu trữ tôi là Chủ dự án hoặc Biên tập, kèm thành viên giao việc được (không phải Viewer). */
    public function createChoices(User $user): array
    {
        return $user->projects()->wherePivotIn('role', ProjectMember::WORKERS)
            ->whereNull('projects.archived_at')->with('members.user:id,name')->orderBy('projects.name')->get()
            ->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'route' => $p->route_color,
                'role' => $p->pivot->role,
                'people' => $p->members->whereIn('role', ProjectMember::WORKERS)->filter(fn ($m) => $m->user)
                    ->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user->name])->values()->all(),
            ])->values()->all();
    }

    /**
     * UC04.02: dự án tôi là thành viên, kèm vai trò, sao, chủ, Set status và hạn dự án. Dự án lưu trữ xếp cuối
     * (giao diện sắp xếp tiếp).
     */
    public function listFor(User $user)
    {
        return $user->projects()->with(['members.user:id,name'])->get()->map(function (Project $p) {
            return [
                'id' => $p->id,
                'name' => $p->name,
                'route' => $p->route_color,
                'role' => $p->pivot->role,
                'starred' => (bool) $p->pivot->starred,
                'archived' => (bool) $p->archived_at,
                'status' => $p->status, // Đợt 25: nhãn Set status
                'due_date' => $p->due_date?->toDateString(), // Đợt 25: hạn của cả dự án (Project settings)
                'owner' => $p->members->firstWhere('role', ProjectMember::OWNER)?->user?->name,
                'members' => $p->members->count(),
                'member_names' => $p->members->map(fn ($m) => $m->user?->name)->filter()->values()->all(),
            ];
        })->sortBy([['archived', 'asc'], ['name', 'asc']])->values();
    }

    /** UC04.01 1a, 1b: đổi tên; lưu trữ là chỉ đọc (BR04.04), bỏ lưu trữ trở lại như cũ (dấu sao giữ nguyên). */
    public function update(Project $project, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $project->name = trim($data['name']);
        }
        if (array_key_exists('dependency_shift', $data)) {
            $project->dependency_shift = $data['dependency_shift']; // Đợt 16
        }
        foreach (['due_date', 'work_days', 'color', 'time_tracking'] as $key) { // Đợt 25, BR07.01
            if (array_key_exists($key, $data)) {
                $project->$key = $data[$key];
            }
        }
        if (array_key_exists('archived', $data)) {
            $project->archived_at = $data['archived'] ? ($project->archived_at ?? now()) : null;
        }
        $project->save();
    }

    /** UC04.01 1c, BR04.05: xóa mềm cùng việc, message trong một lô; trả batch_id cho Undo. */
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
     * UC04.01: tạo dự án, người tạo là Chủ dự án. Blank: một section, Story points, tab mặc định; từ mẫu của chính người tạo
     * (2026-11-05, thay BR04.12): section, field, tab, mốc chưa có hạn theo mẫu. Không giữ liên kết với mẫu.
     *
     * @param  array{color?: int, work_days?: string, views?: list<string>, default_view?: string}  $setup  BR04.14, bước thiết lập; mẫu có work_days, tab riêng
     */
    public function create(User $owner, string $name, ?ProjectTemplate $template = null, ?string $start = null, array $setup = []): Project
    {
        return DB::transaction(function () use ($owner, $name, $template, $start, $setup) {
            $views = isset($setup['views']) ? array_values(array_intersect(View::CHOICES, [...$setup['views'], 'list'])) : View::PROJECT; // BR03.01: luôn có List
            $project = Project::create(['name' => $name, 'time_tracking' => ! $template && in_array('timesheets', $views, true)] + Arr::only($setup, ['color', 'work_days']));
            $project->members()->create(['user_id' => $owner->id, 'role' => ProjectMember::OWNER]);
            if ($template) {
                [$section, $milestones] = $this->templates->apply($project, $template, $owner, $start);
                $template->update(['used_at' => now()]);
            } else {
                $section = $project->fields()->create(Field::section(Field::PROJECT_SECTIONS));
                $project->fields()->create(Field::storyPoints());
                $milestones = [];
            }
            // BR03.01: tab của mẫu luôn có List (lấy từ một dự án thật); mẫu không có tab nào thì dùng tab mặc định
            if (! $project->views()->exists()) {
                $project->views()->createMany(View::defaults($views, $setup['default_view'] ?? 'list'));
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

    /**
     * G4, Baseline của Gantt (như Asana): ngày bắt đầu và hạn của các việc trong dự án lúc hết ngày $date theo múi giờ
     * người xem, dựng lại từ nhật ký (không có bảng riêng): giá trị hiện tại, trường nào có dòng nhật ký sau mốc thì lấy
     * giá trị cũ của dòng sớm nhất sau mốc. Việc tạo sau mốc không có; việc trong Trash không trả (Gantt không vẽ).
     * shortcut: dòng gộp 5 phút (BR12.01) bắt đầu trước nửa đêm và nối sau nửa đêm làm mốc đó lệch, chỉ trong 5 phút quanh mốc.
     * shortcut: việc chuyển vào dự án sau mốc vẫn có (với ngày lúc đó), việc chuyển đi thì không; khi cần đúng tuyệt đối thì
     * xét dòng nhật ký đổi project_id. Giờ bắt đầu (start_time) không dựng lại: thanh Gantt chỉ cần ngày.
     *
     * @return array<int, array{start: string, due: string}> id việc => ngày theo dạng của TaskPresenter
     */
    public function baseline(Project $project, string $date, User $viewer): array
    {
        $tz = $viewer->timezone;
        $cutoff = Carbon::parse($date, $tz)->endOfDay()->utc();
        $plan = $project->tasks()->where('created_at', '<=', $cutoff)->get(['id', 'start_date', 'due_at'])
            ->mapWithKeys(fn (Task $t) => [$t->id => ['start_date' => $t->getRawOriginal('start_date'), 'due_at' => $t->getRawOriginal('due_at')]])
            ->all();

        // Mới trước cũ (id tăng theo thời gian): dòng sớm nhất sau mốc được ghi sau cùng. Chỉ đọc dòng có đổi ngày, từng dòng
        // một (rà soát: dự án lớn, lịch sử dài); việc của dự án lấy bằng truy vấn con thay vì danh sách id
        AuditLog::where('auditable_type', (new Task)->getMorphClass())
            ->whereIn('auditable_id', $project->tasks()->where('created_at', '<=', $cutoff)->select('id'))
            ->where('created_at', '>', $cutoff)
            ->whereRaw("JSON_CONTAINS_PATH(old_values, 'one', '$.start_date', '$.due_at')")
            ->orderByDesc('id')->toBase()->select(['auditable_id', 'old_values'])->cursor()
            ->each(function (object $log) use (&$plan) {
                $old = json_decode($log->old_values, true);
                foreach (['start_date', 'due_at'] as $key) {
                    if (isset($plan[$log->auditable_id]) && array_key_exists($key, $old)) {
                        $plan[$log->auditable_id][$key] = $old[$key];
                    }
                }
            });

        return array_map(fn (array $v) => [
            'start' => $v['start_date'] ? substr($v['start_date'], 0, 10) : '',
            'due' => TaskDates::formatDue($v['due_at'] ? Carbon::parse($v['due_at'], 'UTC') : null, $tz),
        ], $plan);
    }
}
