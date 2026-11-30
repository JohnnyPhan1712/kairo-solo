<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Import CSV vào dự án và Export CSV của view List (UC15, UC21; FR17, FR20, BR18, BR12).
 * Đọc tệp bằng fgetcsv có sẵn của PHP; xem trước không ghi gì, nhập là một lô của AuditService (Undo cả lô).
 */
class CsvService
{
    const MAX_BYTES = 1048576; // BR18: 1 MB, 500 dòng

    const MAX_ROWS = 500;

    const MAX_SECTIONS = 100;  // như FieldController

    const TARGETS = ['title', 'assignee', 'due', 'section', 'description', 'points'];

    // Tự ghép theo tên cột (bước 2 của hộp Import CSV, shared/import-dialog)
    const GUESS = ['title' => '/^(title|task|name|tên|việc)/u', 'assignee' => '/(assignee|owner|email|người)/u', 'due' => '/(due|deadline|hạn)/u',
        'section' => '/(section|stage|status|nhóm)/u', 'description' => '/(desc|note|mô tả)/u', 'points' => '/(point|sp$|điểm)/u'];

    // Cột của List theo thứ tự COLUMNS trong resources/js/tasks/helpers.js; không có Planned (BR12)
    const COLUMNS = ['assignee' => 'Assignee', 'due' => 'Due date', 'estimate' => 'Estimated time (hours)', 'actual' => 'Actual time (hours)', 'projects' => 'Project', 'visibility' => 'Task visibility', 'createdBy' => 'Created by',
        'created' => 'Created on', 'modified' => 'Last modified on', 'completed' => 'Completed on', 'blockedBy' => 'Blocked by',
        'blocking' => 'Blocking', 'files' => 'Attachments'];

    const ONLY = ['assignee' => 'project', 'projects' => 'my', 'visibility' => 'my', 'blockedBy' => 'project', 'blocking' => 'project'];

    public function __construct(private TaskService $tasks, private AuditService $audit) {}

    // ---------- Import (UC21) ----------

    /** UC21 2–3, 4a: đọc, ghép cột (không gửi map thì tự đoán), kiểm từng dòng; chưa ghi gì. */
    public function preview(Project $project, string $text, ?array $map, array $defaults = []): array
    {
        $check = $this->check($project, $text, $map, $defaults);
        unset($check['values']);

        return $check;
    }

    /** UC21 5: kiểm lại toàn bộ, rồi tạo việc cho mọi dòng hợp lệ trong một lô kèm dòng "imported" của dự án. */
    public function import(Project $project, User $user, string $text, ?array $map, string $name, array $defaults = []): array
    {
        $check = $this->check($project, $text, $map, $defaults);
        $values = array_filter($check['values']);
        if (! $values) {
            $this->fail('file', 'There are no rows to import. Fix the rows marked in the preview.'); // UC21 4b
        }
        $skipped = count($check['rows']) - count($values);

        $batch = $this->audit->batch(function () use ($project, $user, $values, $skipped, $name) {
            $this->audit->record($project, 'imported', null, ['count' => count($values), 'skipped' => $skipped, 'file' => $name]);

            // Section mới (BR18): đọc lại trong giao dịch để không tạo trùng với section vừa được thêm
            $section = $project->fields()->where('system_key', Field::SECTION)->lockForUpdate()->firstOrFail();
            $options = $section->options;
            $byName = array_combine(array_map(fn ($o) => Str::lower($o['name']), $options), array_column($options, 'id'));
            foreach ($values as $v) {
                if ($v['section'] !== '' && ! isset($byName[Str::lower($v['section'])])) {
                    $options[] = $o = Field::option($v['section']);
                    $byName[Str::lower($v['section'])] = $o['id'];
                }
            }
            if (count($options) > count($section->options)) {
                $section->update(['options' => $options]);
            }
            $points = $project->fields()->where('system_key', Field::POINTS)->value('id');

            foreach ($values as $v) {
                $this->createTask($user, $project, [
                    'title' => $v['title'],
                    'description' => $v['description'],
                    'assignee_id' => $v['assignee_id'],
                    'due' => $v['due'],
                    'field_values' => [$section->id => $v['section'] === '' ? $options[0]['id'] : $byName[Str::lower($v['section'])]]
                        + ($points && $v['points'] !== null ? [$points => $v['points']] : []),
                ]);
            }
        });

        return ['count' => count($values), 'skipped' => $skipped, 'batch_id' => $batch];
    }

    /**
     * BR18: việc nhập vào todo ngay với người phụ trách trong tệp (người nhập chủ động phân công); dữ liệu đã kiểm ở check(), chạy trong lô Import. Chuyển từ TaskService::import (rà soát H2).
     */
    private function createTask(User $user, Project $project, array $data): void
    {
        $task = new Task([
            'title' => $data['title'],
            'description' => $data['description'],
            'creator_id' => $user->id,
            'project_id' => $project->id,
            'assignee_id' => $data['assignee_id'],
            'status' => Task::TODO,
            'source' => 'csv',
            'position' => Task::nextPosition('project_id', $project->id, 'position'),
            'field_values' => $data['field_values'],
        ]);
        $task->due_at = TaskDates::parseDue($data['due'], $user->timezone);
        $task->assignee_id && $this->tasks->guardColumn($project, $user, 'assignee'); // Đợt 20
        $task->due_at && $this->tasks->guardColumn($project, $user, 'due');
        $task->save();
        if ($task->assignee_id) {
            // Lưu lần hai để section My tasks của người phụ trách (field cá nhân) không vào nhật ký của dự án (BR10)
            $task->putInMyTasks($task->assignee);
            $task->save();
        }
    }

    /** Bảng xem trước: dòng, ghép cột, lỗi từng dòng (UC21 3a), section sẽ tạo, số dòng hợp lệ; values là dòng đã đọc để nhập. */
    /** $defaults (Đợt 25): ['section' => id lựa chọn Section, 'assignee' => tên thành viên] cho dòng để trống ô đó. */
    private function check(Project $project, string $text, ?array $map, array $defaults = []): array
    {
        [$head, $rows] = $this->read($text);
        if ($map === null) {
            $map = $this->guess($head);
            if (! in_array('title', $map, true)) {
                $this->fail('file', 'No column is called Title. The first row must name the columns, and one of them must be the task title.');
            }
        } else {
            $map = array_slice(array_pad(array_values($map), count($head), null), 0, count($head));
            $used = array_filter($map);
            if (count($used) !== count(array_unique($used))) {
                $this->fail('map', 'Each field can be matched to one column only.');
            }
        }

        $members = $project->members()->with('user:id,email,name')->get()
            ->mapWithKeys(fn ($m) => [Str::lower($m->user->email) => $m])->all();
        $options = $project->fields()->where('system_key', Field::SECTION)->value('options') ?? [];
        $sections = array_map(fn ($o) => Str::lower($o['name']), $options);
        $defSection = '';
        if (($defaults['section'] ?? null) !== null) {
            $defSection = collect($options)->firstWhere('id', $defaults['section'])['name'] ?? $this->fail('default_section', 'That section is no longer in the project.');
        }
        $defMember = null;
        if (($defaults['assignee'] ?? null) !== null) {
            $named = collect($members)->filter(fn ($m) => $m->user->name === $defaults['assignee']);
            $named->count() === 1 || $this->fail('default_assignee', "{$defaults['assignee']} is not one member of this project. Use the Assignee column instead.");
            $defMember = $named->first();
            in_array($defMember->role, ProjectMember::WORKERS) || $this->fail('default_assignee', "{$defaults['assignee']} is a {$defMember->role} and can’t be given tasks");
        }
        $new = [];
        $problems = $values = [];

        foreach ($rows as $row) {
            $get = fn ($key) => ($i = array_search($key, $map, true)) === false ? '' : $row[$i];
            [$title, $email, $due, $section, $desc, $pts] = array_map($get, self::TARGETS);
            $section = $section === '' ? $defSection : $section;
            $member = $email === '' ? $defMember : $members[Str::lower($email)] ?? false;
            $date = $due === '' ? '' : $this->date($due);
            $isNew = $section !== '' && ! in_array(Str::lower($section), $sections) && ! isset($new[Str::lower($section)]);

            $problem = match (true) {
                $title === '' => 'Title is empty',
                mb_strlen($title) > 255 => 'Title is longer than 255 characters',
                $member === false => "$email is not a member of this project",
                $member && ! in_array($member->role, ProjectMember::WORKERS) => "$email is a {$member->role} and can’t be given tasks", // BR18
                $date === null => "Due date $due is not a date (use YYYY-MM-DD or DD/MM/YYYY)",
                $pts !== '' && ! preg_match('/^\d+(\.\d+)?$/', $pts) => 'Story points must be a number, 0 or more',
                strlen($desc) > 65535 => 'Description is too long',
                mb_strlen($section) > 100 => 'Section name is longer than 100 characters',
                $isNew && count($sections) + count($new) >= self::MAX_SECTIONS => 'This project already has '.self::MAX_SECTIONS.' sections',
                default => '',
            };
            if ($problem === '' && $isNew) {
                $new[Str::lower($section)] = $section;
            }
            $problems[] = $problem;
            $values[] = $problem !== '' ? null : [
                'title' => $title, 'description' => $desc === '' ? null : $desc, 'assignee_id' => $member?->user_id,
                'due' => $date, 'section' => $section, 'points' => $pts === '' ? null : $pts + 0,
            ];
        }

        return ['head' => $head, 'rows' => $rows, 'map' => $map, 'problems' => $problems,
            'new_sections' => array_values($new), 'ready' => count(array_filter($values)), 'values' => $values];
    }

    /** BR18: tối đa 1 MB và 500 dòng, UTF-8 (có hoặc không BOM), dấu phẩy hoặc chấm phẩy, dòng đầu là tên cột. */
    private function read(string $text): array
    {
        if (strlen($text) > self::MAX_BYTES) {
            $this->fail('file', 'The file is larger than 1 MB. Split it and import the parts one by one.');
        }
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text);
        if (! mb_check_encoding($text, 'UTF-8')) {
            $this->fail('file', 'Kairo could not read this file. Save it from Google Sheets as File › Download › Comma-separated values (.csv).');
        }

        $first = preg_split('/\R/', ltrim($text), 2)[0];
        $sep = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $text);
        rewind($fh);
        $all = [];
        while (($row = fgetcsv($fh, null, $sep, '"', '')) !== false) {
            $row = array_map($this->cell(...), $row);
            if (implode('', $row) !== '') {
                $all[] = $row; // dòng trống bị bỏ
            }
        }
        fclose($fh);

        if (! $all) {
            $this->fail('file', 'There is nothing to import. Choose a file or paste the rows.');
        }
        if (count($all) > self::MAX_ROWS + 1) {
            $this->fail('file', 'The file has '.(count($all) - 1).' rows. Import at most '.self::MAX_ROWS.' rows at a time.');
        }
        $head = array_shift($all);
        if (! $all) {
            $this->fail('file', 'The file has no rows under the column names. Add the tasks below the first row.');
        }

        // Mỗi dòng đúng số cột của dòng tiêu đề
        return [$head, array_map(fn ($r) => array_slice(array_pad($r, count($head), ''), 0, count($head)), $all)];
    }

    /** Bỏ khoảng trắng; ô Kairo đã thêm dấu ' khi xuất (chống công thức, BR12) thì bỏ dấu đó để nhập lại đúng chữ. */
    private function cell(?string $c): string
    {
        $c = trim((string) $c);

        return preg_match("/^'[=+\-@\t\r]/", $c) ? substr($c, 1) : $c;
    }

    /** Mỗi đích chỉ ghép một cột (cột đầu tiên khớp). */
    private function guess(array $head): array
    {
        $map = [];
        foreach ($head as $h) {
            $h = mb_strtolower(trim($h));
            $hit = collect(self::GUESS)->search(fn ($re) => preg_match($re, $h));
            $map[] = $hit && ! in_array($hit, $map, true) ? $hit : null;
        }

        return $map;
    }

    /** Due date: YYYY-MM-DD hoặc DD/MM/YYYY, có thể kèm HH:MM; trả dạng hạn của giao diện, null khi sai. */
    private function date(string $d): ?string
    {
        if (! preg_match('#^(?:(\d{4})-(\d{2})-(\d{2})|(\d{2})/(\d{2})/(\d{4}))(?:[ T](\d{2}):(\d{2}))?$#', $d, $m)) {
            return null;
        }
        [$y, $mo, $day] = $m[1] !== '' ? [$m[1], $m[2], $m[3]] : [$m[6], $m[5], $m[4]];
        $time = isset($m[7]) ? "$m[7]:$m[8]" : null;
        if (! checkdate((int) $mo, (int) $day, (int) $y) || ($time && ($m[7] > 23 || $m[8] > 59))) {
            return null;
        }

        return "$y-$mo-$day".($time ? "T$time" : '');
    }

    // ---------- Export (UC15) ----------

    /**
     * BR12: $ids là việc theo thứ tự đang hiện (Current view, gồm cả bộ lọc tạm và ô tìm), $cols là khóa cột theo thứ tự.
     * All tasks: thêm mọi việc còn lại của nơi đó; việc ngoài nơi đó hoặc người xem không thấy thì bỏ. Trả [tên tệp, nội dung].
     */
    /** $groupHead, $groupOf (Đợt 25): view đang nhóm thì thêm cột nhóm sau Name, nhãn theo id việc (việc con lấy của việc cha). */
    public function export(User $user, ?Project $project, array $ids, array $cols, bool $allRows, bool $allCols, bool $subtasks,
        ?string $groupHead = null, array $groupOf = []): array
    {
        // My tasks: việc con mình phụ trách là dòng riêng như ở List (BR04)
        $place = $project ? $project->tasks()->whereNull('parent_id') : Task::where('assignee_id', $user->id);
        $tasks = $place->with(['parent:id,title', 'project:id,name,time_tracking', 'assignee:id,name', 'creator:id,name', 'blockedBy:id,title', 'blocking:id,title',
            'attachments:id,attachable_type,attachable_id,inline', 'subtasks.project:id,name,time_tracking', 'subtasks.assignee:id,name', 'subtasks.creator:id,name', 'subtasks.attachments:id,attachable_type,attachable_id,inline'])
            ->orderBy($project ? 'position' : 'my_position')->get()->keyBy('id');
        $list = $tasks->only($ids)->sortBy(fn ($t) => array_search($t->id, $ids))->values();
        if ($allRows) {
            $list = $list->concat($tasks->except($ids)->values());
        }
        if ($subtasks) { // việc con đã nằm dưới việc cha có trong tệp thì không thành dòng riêng nữa
            $list = $list->reject(fn (Task $t) => $t->parent_id && $list->contains('id', $t->parent_id))->values();
        }

        // Cột: có sẵn của nơi đó, Section, Story points, rồi field của nơi đó (field cá nhân của người khác không có, BR10)
        $fields = ($project ?? $user)->fields()->orderBy('position')->get();
        $defs = array_filter(self::COLUMNS, fn ($k) => ! isset(self::ONLY[$k]) || self::ONLY[$k] === ($project ? 'project' : 'my'), ARRAY_FILTER_USE_KEY);
        if ($project && ! $project->time_tracking) {
            unset($defs['actual']); // BR105
        }
        foreach ($fields->sortBy(fn ($f) => [$f->system_key === Field::SECTION ? 0 : ($f->system_key === Field::POINTS ? 1 : 2), $f->position]) as $f) {
            $defs[(string) $f->id] = $f;
        }
        $keys = array_values(array_unique(array_intersect($cols, array_map('strval', array_keys($defs)))));
        if ($allCols) {
            $keys = array_values(array_unique([...$keys, ...array_map('strval', array_keys($defs))]));
        }

        $peopleKeys = array_filter($keys, fn ($k) => $defs[$k] instanceof Field && $defs[$k]->type === 'people');
        $names = $peopleKeys ? User::whereIn('id', $tasks->toBase()->concat($tasks->flatMap->subtasks)->flatMap(fn (Task $t) => collect($peopleKeys)->flatMap(fn ($k) => $t->field_values[$k] ?? [])))->pluck('name', 'id')->all() : [];
        if (in_array('actual', $keys)) {
            TaskPresenter::loadActual($tasks, $user);
            TaskPresenter::loadActual(new EloquentCollection($tasks->flatMap->subtasks->all()), $user);
        }

        $tz = $user->timezone;
        $stamp = fn ($at) => $at?->copy()->tz($tz)->format('Y-m-d\TH:i') ?? '';
        $cell = fn (Task $t, string $key) => match ($key) {
            'assignee' => $t->assignee?->name ?? '',
            'due' => ($t->start_date ? $t->start_date->toDateString().'/' : '').TaskDates::formatDue($t->due_at, $tz),
            'estimate' => ! $t->estimate_minutes ? '' : round($t->estimate_minutes / 60, 2), // D12: giờ dạng số để cộng được trong bảng tính
            'actual' => ! $t->tracksTimeFor($user) || ! $t->getAttribute('actual_minutes') ? '' : round($t->getAttribute('actual_minutes') / 60, 2),
            'projects' => $t->project?->name ?? '',
            'visibility' => $t->parent_id ? 'See parent' : ($t->project_id ? 'Project members' : 'Only me'), // như List (tasks/store.js visibility)
            'createdBy' => $t->creator?->name ?? '',
            'created' => $stamp($t->created_at),
            'modified' => $stamp($t->updated_at),
            'completed' => $stamp($t->completed_at),
            'blockedBy' => $t->blockedBy->pluck('title')->implode('; '),
            'blocking' => $t->blocking->pluck('title')->implode('; '),
            'files' => $t->attachments->reject->inline->count() ?: '',
            default => $this->fieldText($defs[$key], $t->field_values[$key] ?? null, $names),
        };
        $group = fn (Task $t, ?Task $parent) => $groupHead ? [$groupOf[$t->id] ?? ($parent ? $groupOf[$parent->id] ?? '' : '')] : [];
        $line = fn (Task $t, ?Task $parent) => [$t->title, ...$group($t, $parent), ...array_map(fn ($k) => $cell($t, $k), $keys), ...($subtasks ? [$parent?->title ?? ''] : [])];

        $rows = [['Name', ...($groupHead ? [$groupHead] : []), ...array_map(fn ($k) => is_string($defs[$k]) ? $defs[$k] : $defs[$k]->name, $keys), ...($subtasks ? ['Parent task'] : [])]];
        foreach ($list as $t) {
            $rows[] = $line($t, $t->parent);
            foreach ($subtasks ? $t->subtasks : [] as $s) {
                $rows[] = $line($s, $t); // BR12: việc con thành dòng riêng kèm Parent task
            }
        }
        $place = $project ? $project->name : 'My tasks';

        return [Str::slug($place).'-'.now()->tz($tz)->toDateString().'.csv', $this->csv($rows)];
    }

    /**
     * Giá trị field ở dạng chữ: tên option, tên người, nhiều giá trị nối bằng "; " (BR12).
     *
     * @param  array<int|string, string>  $people
     */
    private function fieldText(Field $field, mixed $v, array $people): string
    {
        $names = $field->type === 'people' ? $people : array_column($field->options ?? [], 'name', 'id');

        return match ($field->type) {
            'single_select' => $names[$v] ?? '',
            'multi_select', 'people' => implode('; ', array_filter(array_map(fn ($id) => $names[$id] ?? null, (array) $v))),
            default => (string) ($v ?? ''),
        };
    }

    /** BR12: UTF-8 có BOM, dấu phẩy, dòng CRLF; ô bắt đầu bằng = + - @ Tab CR thêm dấu ' (chống CSV injection). */
    public function csv(array $rows): string
    {
        return implode('', iterator_to_array($this->lines($rows), false));
    }

    /**
     * Từng dòng của tệp CSV (BOM ở đầu, không xuống dòng ở cuối), để gửi dần.
     *
     * @param  iterable<array<int, mixed>>  $rows
     * @return \Generator<int, string>
     */
    public function lines(iterable $rows): \Generator
    {
        $esc = function ($v) {
            $s = (string) ($v ?? '');
            if (preg_match('/^[=+\-@\t\r]/', $s)) {
                $s = "'".$s;
            }

            return preg_match('/[",\n\r]/', $s) ? '"'.str_replace('"', '""', $s).'"' : $s;
        };
        $lead = "\xEF\xBB\xBF";
        foreach ($rows as $r) {
            yield $lead.implode(',', array_map($esc, $r));
            $lead = "\r\n";
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
