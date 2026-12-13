<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Tổ chức việc (UC04.03, UC04.04; BR04.03, BR04.04). Section là option của field Section.
 * Bỏ option hay xóa field chạy trong một lô (dời hoặc xóa giá trị trên việc) để Undo trả lại nguyên trạng (BR15.04).
 */
class FieldService
{
    const TYPES = ['single_select', 'multi_select', 'number', 'text', 'date', 'people'];

    /** Cách hiện của field Number; chỉ đổi cách hiện, giá trị lưu vẫn là số. */
    const FORMATS = ['number', 'percent', 'currency'];

    public function __construct(private AuditService $audit) {}

    /** Luật của `format` ở request tạo, sửa field và lưu mẫu thuộc tính. */
    public static function formatRules(): array
    {
        return [
            'format' => ['sometimes', 'nullable', 'array:kind,decimals,currency'],
            'format.kind' => ['required_with:format', 'in:'.implode(',', self::FORMATS)],
            'format.decimals' => ['required_with:format', 'integer', 'between:0,6'],
            'format.currency' => ['nullable', 'required_if:format.kind,currency', 'in:'.implode(',', ProjectBudget::CURRENCIES)],
        ];
    }

    /** Chỉ giữ phần dùng tới: tiền tệ chỉ khi là currency, field không phải Number thì không có định dạng. */
    public static function format(string $type, ?array $format): ?array
    {
        if ($type !== 'number' || ! $format) {
            return null;
        }

        return ['kind' => $format['kind'], 'decimals' => (int) $format['decimals']] + ($format['kind'] === 'currency' ? ['currency' => $format['currency']] : []);
    }

    public function create(Project|User $owner, array $data): Field
    {
        $this->checkName($owner, $data['name']);
        $select = str_ends_with($data['type'], 'select');

        return $owner->fields()->create([
            'name' => trim($data['name']),
            'type' => $data['type'],
            'options' => $select ? $this->options($data['options'] ?? []) : null,
            'format' => self::format($data['type'], $data['format'] ?? null),
            'position' => (int) $owner->fields()->max('position') + 1,
        ]);
    }

    /** Trả batch_id khi có option bị bỏ (việc đã được dời hoặc xóa giá trị), để hiện Undo. */
    public function update(Field $field, array $data): ?string
    {
        $changes = [];
        if (array_key_exists('name', $data) && trim($data['name']) !== $field->name) {
            if ($field->system_key) {
                $this->fail('name', 'Section and Story points cannot be renamed.');
            }
            $this->checkName($field->project ?? $field->user, $data['name'], $field->id);
            $changes['name'] = trim($data['name']);
        }
        if (array_key_exists('format', $data)) {
            if ($field->type !== 'number' || $field->system_key) {
                $this->fail('format', 'Only your own number fields have a format.');
            }
            $changes['format'] = self::format($field->type, $data['format']);
        }
        $removed = [];
        if (array_key_exists('options', $data)) {
            if (! str_ends_with($field->type, 'select')) {
                $this->fail('options', 'Only select fields have options.');
            }
            $changes['options'] = $this->options($data['options']);
            if ($field->system_key === Field::SECTION && ! $changes['options']) {
                $this->fail('options', 'Keep at least one section.'); // BR04.03
            }
            $removed = array_diff(array_column($field->options ?? [], 'id'), array_column($changes['options'], 'id'));
        }
        if (! $removed) {
            $field->update($changes);

            return null;
        }

        return $this->audit->batch(function () use ($field, $changes, $removed) {
            $field->update($changes);
            $first = $field->options[0]['id'];
            foreach ($this->itemsWith($field) as $item) {
                $values = $item->field_values;
                $v = $values[$field->id];
                if ($field->system_key === Field::SECTION) {
                    $values[$field->id] = in_array($v, $removed) ? $first : $v; // BR04.03: về section đầu
                } elseif (is_array($v)) {
                    $values[$field->id] = array_values(array_diff($v, $removed));
                } elseif (in_array($v, $removed)) {
                    $values[$field->id] = null; // BR04.04: option bị bỏ thì thành trống
                }
                $item->update(['field_values' => array_filter($values, fn ($x) => $x !== null && $x !== []) ?: null]);
            }
        });
    }

    /** Rà soát L3: thêm một option sau option `after` (không có thì ở cuối). Không kiểm version: hai người cùng thêm thì cả hai còn. */
    public function addOption(Field $field, array $data, ?string $after): ?string
    {
        return $this->onOptions($field, null, function ($options) use ($data, $after) {
            $ids = array_column($options, 'id');
            if (isset($data['id']) && in_array($data['id'], $ids, true)) {
                $this->fail('options', 'This option already exists.');
            }
            $at = $after === null ? false : array_search($after, $ids, true);
            array_splice($options, $at === false ? count($options) : $at + 1, 0, [array_intersect_key($data, ['id' => 1, 'name' => 1, 'color' => 1])]);

            return $options;
        });
    }

    /** Đổi tên hoặc màu một option; version lệch thì 409. */
    public function editOption(Field $field, string $id, array $data, ?string $version): ?string
    {
        return $this->onOptions($field, $version, fn ($options) => array_map(
            fn ($o) => $o['id'] === $id ? array_merge($o, $data) : $o, $this->having($options, $id)));
    }

    /** Bỏ một option (section: việc về section đầu, BR04.03); trả batch_id để Undo. */
    public function removeOption(Field $field, string $id, ?string $version): ?string
    {
        return $this->onOptions($field, $version, fn ($options) => array_values(array_filter(
            $this->having($options, $id), fn ($o) => $o['id'] !== $id)));
    }

    /** Đổi thứ tự option (kể cả section, BR04.03): `ids` phải gồm đúng các option đang có, version lệch hoặc danh sách cũ trả 409. */
    public function reorderOptions(Field $field, array $ids, ?string $version = null): ?string
    {
        return DB::transaction(function () use ($field, $ids, $version) {
            $locked = Field::lockForUpdate()->findOrFail($field->id);
            if (! str_ends_with($locked->type, 'select')) {
                $this->fail('options', 'Only select fields have options.');
            }
            $stale = 'Someone else changed these '.($locked->system_key === Field::SECTION ? 'sections' : 'options').'. The latest list is loaded.';
            abort_if($version !== null && $version !== $locked->version(), 409, $stale);
            $byId = [];
            foreach ($locked->options ?? [] as $o) {
                $byId[$o['id']] = $o;
            }
            $existing = array_keys($byId);
            $sortedExisting = $existing;
            $sortedIds = array_values($ids);
            sort($sortedExisting);
            sort($sortedIds);
            abort_unless($sortedExisting === $sortedIds, 409, $stale);

            $ordered = array_map(fn (string $id) => $byId[$id], $ids);
            $locked->update(['options' => $ordered]);

            return null;
        });
    }

    /** Khóa dòng field, kiểm version với bản trong CSDL rồi lưu danh sách mới qua update() (giữ BR04.03, BR04.04, Undo). */
    private function onOptions(Field $field, ?string $version, callable $edit): ?string
    {
        return DB::transaction(function () use ($field, $version, $edit) {
            $locked = Field::lockForUpdate()->findOrFail($field->id);
            abort_if($version !== null && $version !== $locked->version(), 409, 'Someone else changed these '.($locked->system_key === Field::SECTION ? 'sections' : 'options').'. The latest list is loaded.');

            return $this->update($locked, ['options' => $edit($locked->options ?? [])]);
        });
    }

    private function having(array $options, string $id): array
    {
        abort_unless(in_array($id, array_column($options, 'id'), true), 404);

        return $options;
    }

    /**
     * UC04.04 1b: xóa field cùng giá trị trên mọi việc. ponytail: giá trị của field cá nhân trên việc dự án
     * không ghi nhật ký, nên Undo không trả lại chúng; thêm bản lưu riêng nếu cần.
     */
    public function delete(Field $field): string
    {
        if ($field->system_key) {
            $this->fail('field', 'Section and Story points cannot be deleted.');
        }

        return $this->audit->batch(function () use ($field) {
            foreach ($this->itemsWith($field) as $item) {
                $item->update(['field_values' => array_diff_key($item->field_values, [$field->id => 1]) ?: null]);
            }
            $field->delete();
        });
    }

    /** Rà soát P6: chỉ quét việc của dự án có field, hoặc việc chủ field phụ trách (field cá nhân chỉ có giá trị ở đó, BR04.04). */
    private function itemsWith(Field $field)
    {
        return Task::withTrashed() // Documents không có custom field (Đợt 6)
            ->when($field->project_id, fn ($q, $id) => $q->where('project_id', $id), fn ($q) => $q->where('assignee_id', $field->user_id))
            ->whereNotNull("field_values->{$field->id}")->get();
    }

    /** Tên không trùng trong cùng chủ (BR04.04). */
    private function checkName(Project|User $owner, string $name, ?int $except = null): void
    {
        $taken = $owner->fields()->where('id', '!=', $except)->get()
            ->contains(fn ($f) => Str::lower($f->name) === Str::lower(trim($name)));
        if ($taken) {
            $this->fail('name', 'A field with this name already exists.');
        }
    }

    /** Option: tên bắt buộc, không trùng; id do trình duyệt đặt được giữ (việc đã chọn option theo id). */
    private function options(array $options): array
    {
        $names = array_map(fn ($o) => Str::lower(trim($o['name'])), $options);
        if (count($names) !== count(array_unique($names))) {
            $this->fail('options', 'Two options have the same name.');
        }

        return array_map(fn ($o) => [
            'id' => $o['id'] ?? Str::random(8),
            'name' => trim($o['name']),
            'color' => $o['color'] ?? 3,
        ], array_values($options));
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
