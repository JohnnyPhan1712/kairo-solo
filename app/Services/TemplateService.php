<?php

namespace App\Services;

use App\Models\Field;
use App\Models\FieldTemplate;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Mẫu do người dùng tự lưu (2026-11-05, thay BR19 mẫu cố định trong mã). Mẫu là của riêng người lưu, không gắn với dự án hay
 * field gốc: sửa, xóa dự án gốc không đổi mẫu, dự án tạo từ mẫu cũng không giữ liên kết. Lưu lại cùng tên là cập nhật mẫu.
 */
class TemplateService
{
    const MAX = 50; // mỗi người, mỗi loại mẫu

    private const TYPE_NAMES = ['single_select' => 'Single-select', 'multi_select' => 'Multi-select', 'number' => 'Number', 'text' => 'Text', 'date' => 'Date', 'people' => 'People'];

    // ---------- Mẫu dự án ----------

    /** Section (cả màu và id option), field dự án, tên các mốc (không ngày), tab kèm cấu hình. Không chép việc, thành viên, tệp. */
    public function saveProject(User $user, Project $project, string $name): ProjectTemplate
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
            'milestones' => $project->tasks()->where('is_milestone', true)->whereNull('parent_id')->orderBy('position')->pluck('title')->all(),
            'views' => $project->views()->orderBy('position')->get()->map(fn ($v) => [
                // Page ghim là page của dự án gốc: không mang sang
                'name' => $v->name, 'type' => $v->type, 'config' => collect($v->config ?? [])->except('page')->map(fn ($c, $k) => $k === 'filters' && is_array($c) ? array_diff_key($c, $people) : $c)->all(), 'is_default' => (bool) $v->is_default,
            ])->all(),
        ];

        return $this->upsert($user->projectTemplates(), trim($name), ['content' => $content]);
    }

    /**
     * Dựng section, field, tab, mốc của dự án mới theo mẫu. Id field cũ trong cấu hình tab (nhóm, cột, sort, tô màu, lọc) đổi
     * sang id field mới; id option giữ nguyên nên lọc theo option vẫn đúng.
     */
    public function apply(Project $project, ProjectTemplate $template): array
    {
        $c = $template->content;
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
            $views->prepend(['name' => 'Overview', 'type' => 'overview', 'config' => [], 'is_default' => false]); // mẫu lưu trước BR110
        }
        foreach ($views as $i => $v) {
            $project->views()->create(['name' => $v['name'], 'type' => $v['type'], 'config' => $this->remap($v['config'], $map),
                'position' => $i, 'is_default' => $v['is_default']]);
        }

        return [$section, $c['milestones'] ?? []];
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
