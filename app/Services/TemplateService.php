<?php

namespace App\Services;

use App\Models\Field;
use App\Models\FieldTemplate;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\Carbon;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mẫu do người dùng tự lưu (2026-11-05, thay BR04.12 mẫu cố định trong mã). Mẫu là của riêng người lưu, không gắn với dự án hay
 * field gốc: sửa, xóa dự án gốc không đổi mẫu, dự án tạo từ mẫu cũng không giữ liên kết. Lưu lại cùng tên là cập nhật mẫu.
 */
class TemplateService
{
    const MAX = 50; // mỗi người, mỗi loại mẫu

    const MAX_TASKS = 500; // BR04.13

    private const TYPE_NAMES = ['single_select' => 'Single-select', 'multi_select' => 'Multi-select', 'number' => 'Number', 'text' => 'Text', 'date' => 'Date', 'people' => 'People'];

    // ---------- Mẫu dự án ----------

    /**
     * Section (cả màu và id option), field dự án, Work days, tab kèm cấu hình; tên các mốc (không ngày), hoặc khi $withTasks
     * (BR04.13) mọi việc chưa xong kèm ngày tương đối. Không chép thành viên, người phụ trách, tệp.
     */
    public function saveProject(User $user, Project $project, string $name, bool $withTasks = false): ProjectTemplate
    {
        $fields = $project->fields()->orderBy('position')->get();
        $section = $fields->firstWhere('system_key', Field::SECTION);
        $people = $fields->where('type', 'people')->map(fn (Field $f) => (string) $f->id)->flip()->all(); // mẫu không chép người: bỏ lọc theo field People
        $content = [
            'section_id' => (string) $section->id,
            'points_id' => (string) $fields->firstWhere('system_key', Field::POINTS)?->id,
            'sections' => $section->options,
            'fields' => $fields->whereNull('system_key')->map(fn (Field $f) => [
                'id' => (string) $f->id, 'name' => $f->name, 'type' => $f->type, 'options' => $f->options, 'format' => $f->format,
            ])->values()->all(),
            'work_days' => $project->work_days ?? 'all',
            'time_tracking' => (bool) $project->time_tracking, // 2026-12-01, như Asana: mẫu giữ Time tracking, không giữ Budget, đơn giá
            'milestones' => $withTasks ? [] : $project->tasks()->where('is_milestone', true)->whereNull('parent_id')->orderBy('position')->pluck('title')->all(),
            // Giá trị People (người) và Date (ngày tuyệt đối của dự án gốc) không chép
            'tasks' => $withTasks ? $this->taskContent($user, $project, $fields->whereIn('type', ['people', 'date'])->map(fn (Field $f) => (string) $f->id)->all()) : [],
            'views' => $project->views()->orderBy('position')->get()->map(fn ($v) => [
                // Page ghim là page của dự án gốc: không mang sang
                'name' => $v->name, 'type' => $v->type, 'config' => collect($v->config ?? [])->except('page')->map(fn ($c, $k) => $k === 'filters' && is_array($c) ? array_diff_key($c, $people) : $c)->all(), 'is_default' => (bool) $v->is_default,
            ])->all(),
        ];

        return $this->upsert($user->projectTemplates(), trim($name), ['content' => $content]);
    }

    /**
     * BR04.13, như Asana: việc chưa xong (việc cha trước con, việc con của việc cha đã xong thì bỏ), ngày thành số ngày sau
     * mốc chuẩn (ngày sớm nhất của các việc, Kairo chưa có ngày bắt đầu dự án), đếm ngày làm việc khi Work days = business.
     * Bỏ người phụ trách, giá trị field People, Date, ảnh và link tệp trong mô tả; phụ thuộc giữa các việc được chép giữ lại.
     * shortcut: business đếm T2–T6 nên ngày cuối tuần dồn sang thứ Hai (bắt đầu T7, hạn T2 thành cùng ngày, mất ngày bắt đầu), như Asana.
     */
    private function taskContent(User $user, Project $project, array $skip): array
    {
        $tasks = $project->tasks()->where('status', '!=', Task::DONE)->orderByRaw('parent_id IS NOT NULL')->orderBy('position')->orderBy('id')->get();
        $parents = $tasks->whereNull('parent_id')->pluck('id')->flip();
        $tasks = $tasks->filter(fn (Task $t) => $t->parent_id === null || isset($parents[$t->parent_id]))->values();
        if ($tasks->count() > self::MAX_TASKS) {
            throw ValidationException::withMessages(['tasks' => 'A template can hold up to '.self::MAX_TASKS." tasks. This project has {$tasks->count()} open tasks. Save it without tasks."]);
        }
        $tz = $user->timezone;
        $due = fn (Task $t) => TaskDates::formatDue($t->due_at, $tz);
        $base = $tasks->flatMap(fn (Task $t) => array_filter([$t->start_date?->toDateString(), substr($due($t), 0, 10)]))->min();
        $business = $project->work_days === 'business';
        $offset = fn (?string $d) => $d ? (int) ($business ? Carbon::parse($base)->diffInWeekdays(Carbon::parse($d)) : Carbon::parse($base)->diffInDays(Carbon::parse($d))) : null;
        $ids = $tasks->pluck('id');
        $deps = DB::table('task_dependencies')->whereIn('task_id', $ids)->whereIn('blocked_by_id', $ids)->get()->groupBy('task_id');
        $files = ['#<img\b[^>]*>#i', '#<a\b[^>]*href="[^"]*/attachments/\d+[^"]*"[^>]*>(.*?)</a>#is']; // không chép tệp: bỏ ảnh, link tệp còn chữ

        return $tasks->map(fn (Task $t) => [
            'id' => $t->id, 'parent' => $t->parent_id, 'title' => $t->title, 'position' => $t->position, 'milestone' => (bool) $t->is_milestone,
            'description' => preg_replace($files, ['', '$1'], (string) $t->getAttribute('description')) ?: null,
            'start' => $offset($t->start_date?->toDateString()), 'start_time' => $t->start_time ? substr($t->start_time, 0, 5) : null,
            'due' => $offset(substr($due($t), 0, 10)), 'due_time' => substr($due($t), 11) ?: null,
            'repeat' => $t->repeat, 'estimate' => $t->estimate_minutes,
            'fields' => array_diff_key($t->field_values ?? [], array_flip($skip)),
            'blocked_by' => $deps->get($t->id)?->pluck('blocked_by_id')->all() ?? [],
        ])->all();
    }

    /**
     * Dựng section, field, tab, mốc (hoặc việc, BR04.13) của dự án mới theo mẫu. Id field cũ trong cấu hình tab (nhóm, cột,
     * sort, tô màu, lọc) và trong giá trị field của việc đổi sang id field mới; id option giữ nguyên nên lọc theo option vẫn đúng.
     */
    public function apply(Project $project, ProjectTemplate $template, ?User $owner = null, ?string $start = null): array
    {
        $c = $template->content;
        $project->update(Arr::only($c, ['work_days', 'time_tracking'])); // mẫu lưu trước 2026-12-01 không có time_tracking: giữ tắt
        $section = $project->fields()->create(['name' => 'Section', 'type' => 'single_select', 'system_key' => Field::SECTION,
            'options' => $c['sections'] ?: [Field::option(Field::PROJECT_SECTIONS[0])], 'position' => 0]);
        $points = $project->fields()->create(Field::storyPoints());
        $map = [$c['section_id'] => (string) $section->id, $c['points_id'] => (string) $points->id];
        foreach ($c['fields'] ?? [] as $i => $f) {
            $map[$f['id']] = (string) $project->fields()->create(['name' => $f['name'], 'type' => $f['type'],
                'options' => $f['options'], 'format' => $f['format'] ?? null, 'position' => $i + 2])->id;
        }
        unset($map['']);
        $views = collect($c['views'] ?? [])->values();
        if ($views->isNotEmpty() && ! $views->contains('type', 'overview')) {
            $views->prepend(['name' => 'Overview', 'type' => 'overview', 'config' => [], 'is_default' => false]); // mẫu lưu trước BR04.07
        }
        foreach ($views as $i => $v) {
            $project->views()->create(['name' => $v['name'], 'type' => $v['type'], 'config' => $this->remap($v['config'], $map),
                'position' => $i, 'is_default' => $v['is_default']]);
        }
        if ($owner && ! empty($c['tasks'])) {
            $this->applyTasks($project, $c['tasks'], $map, $owner, $start, ($c['work_days'] ?? 'all') === 'business');
        }

        return [$section, $c['milestones'] ?? []];
    }

    /** BR04.13: không có ngày bắt đầu thì việc không có ngày (chốt 2026-11-30); ngày giờ theo múi giờ người tạo dự án. */
    private function applyTasks(Project $project, array $rows, array $map, User $owner, ?string $start, bool $business): void
    {
        $day = fn (?int $n) => $start === null || $n === null ? null : ($business ? Carbon::parse($start)->addWeekdays($n) : Carbon::parse($start)->addDays($n))->toDateString();
        $made = [];
        foreach ($rows as $r) { // việc cha đứng trước việc con (sắp lúc lưu)
            $fields = [];
            foreach ($r['fields'] as $k => $v) {
                if (isset($map[(string) $k])) {
                    $fields[$map[(string) $k]] = $v;
                }
            }
            $task = new Task(['creator_id' => $owner->id, 'project_id' => $project->id, 'parent_id' => $r['parent'] ? $made[$r['parent']]->id : null,
                'title' => $r['title'], 'description' => $r['description'], 'status' => Task::TODO, 'is_milestone' => $r['milestone'],
                'position' => $r['position'], 'estimate_minutes' => $r['estimate'], 'field_values' => $fields ?: null]);
            $due = $day($r['due']);
            $begin = $due ? $day($r['start']) : null;
            TaskDates::setDates($task, $owner, ['due' => $due ? $due.($r['due_time'] ? "T{$r['due_time']}" : '') : null,
                'start_date' => $begin ? $begin.($r['start_time'] ? "T{$r['start_time']}" : '') : null, 'repeat' => $due ? $r['repeat'] : null]);
            $task->save();
            $made[$r['id']] = $task;
        }
        $deps = collect($rows)->flatMap(fn ($r) => array_map(fn ($b) => ['task_id' => $made[$r['id']]->id, 'blocked_by_id' => $made[$b]->id], $r['blocked_by']));
        DB::table('task_dependencies')->insert($deps->all()); // một câu lệnh cho cả mẫu
    }

    /** Thay id field cũ (giá trị hoặc khóa là chuỗi id đó) bằng id mới, ở mọi tầng của cấu hình. */
    private function remap(mixed $value, array $map): mixed
    {
        if (is_string($value)) {
            return $map[$value] ?? $value;
        }
        if (! is_array($value)) {
            return $value;
        }
        // Khóa là id field (PHP đổi khóa "4" thành số 4) chỉ có ở object; chỉ số của danh sách giữ nguyên
        $list = array_is_list($value);
        $out = [];
        foreach ($value as $k => $v) {
            $typed = ! $list && in_array($k, ['n', 'from', 'to', 'text'], true); // số, chữ gõ ở dòng lọc, không phải id field
            $out[! $list && isset($map[(string) $k]) ? $map[(string) $k] : $k] = $typed ? $v : $this->remap($v, $map);
        }

        return $out;
    }

    // ---------- Mẫu thuộc tính ----------

    /** Lưu theo tên (trùng tên, không phân biệt hoa thường: cập nhật). Section, Story points đã có ở mọi dự án nên không lưu. */
    public function saveField(User $user, array $data): FieldTemplate
    {
        $name = trim($data['name']);
        if (in_array(mb_strtolower($name), ['section', 'story points'])) {
            throw ValidationException::withMessages(['name' => 'Section and Story points are in every project already.']);
        }
        $select = str_ends_with($data['type'], 'select');
        $options = $select ? array_values(array_map(fn ($o) => ['id' => $o['id'] ?? Str::random(8), 'name' => trim($o['name']), 'color' => $o['color'] ?? null], $data['options'] ?? [])) : null;

        return $this->upsert($user->fieldTemplates(), $name, ['type' => $data['type'], 'options' => $options, 'format' => FieldService::format($data['type'], $data['format'] ?? null)]);
    }

    /** Dạng mục "Saved fields" trong menu Add field (lib: khóa so tên, field cùng tên đã có thì mục ẩn). */
    public static function libraryItem(FieldTemplate $t): array
    {
        $n = count($t->options ?? []);

        return ['id' => $t->id, 'lib' => mb_strtolower($t->name), 'name' => $t->name, 'type' => $t->type, 'options' => $t->options ?? [], 'format' => $t->format,
            'hint' => $n ? implode(', ', array_slice(array_column($t->options, 'name'), 0, 4)).($n > 4 ? ', …' : '') : self::TYPE_NAMES[$t->type] ?? $t->type];
    }

    private function upsert($relation, string $name, array $values)
    {
        $existing = (clone $relation)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first(); // MySQL so tên không phân biệt hoa thường
        $values['name'] = $name;
        if (! $existing && (clone $relation)->count() >= self::MAX) {
            throw ValidationException::withMessages(['name' => 'You can keep up to '.self::MAX.' templates. Delete one you no longer use.']);
        }

        return $existing ? tap($existing)->update($values) : $relation->create($values);
    }
}
