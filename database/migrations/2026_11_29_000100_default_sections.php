<?php

use App\Models\Field;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * 2026-11-27: section mặc định mới (Field::MY_SECTIONS, Field::PROJECT_SECTIONS) cho cả dữ liệu cũ (người dùng đồng ý).
 * Mỗi field Section: section mặc định đứng đầu theo thứ tự (dùng lại option cùng tên, giữ id để việc không đổi chỗ;
 * vài tên cũ đổi tên tại chỗ: Untitled section → To do, In progress → Doing, Later → Do later), rồi các option cũ còn
 * việc dùng (kể cả việc trong Trash); option cũ không việc nào dùng thì bỏ. Chỉ thêm, không xóa gì khi chạy ngược.
 */
return new class extends Migration
{
    private const RENAME = ['untitled section' => 'to do', 'in progress' => 'doing', 'later' => 'do later'];

    public function up(): void
    {
        DB::table('fields')->where('system_key', Field::SECTION)->orderBy('id')
            ->each(function ($f) {
                $defaults = $f->project_id ? Field::PROJECT_SECTIONS : Field::MY_SECTIONS;
                $options = json_decode($f->options ?? '[]', true) ?: [];
                DB::table('fields')->where('id', $f->id)->update(['options' => json_encode($this->merge($options, $defaults, $this->used($f->id)))]);
            });
    }

    /** @return array<int, array{id: string, name: string, color: mixed}> */
    private function merge(array $options, array $defaults, array $used): array
    {
        $key = fn (string $name) => Str::lower(trim($name));
        $out = [];
        foreach ($defaults as $name) {
            // cùng tên trước, rồi tên cũ được đổi sang tên này; chưa có thì tạo mới
            $i = collect($options)->search(fn ($o) => $key($o['name']) === $key($name));
            if ($i === false) {
                $i = collect($options)->search(fn ($o) => (self::RENAME[$key($o['name'])] ?? null) === $key($name));
            }
            if ($i === false) {
                $out[] = Field::option($name);

                continue;
            }
            $out[] = ['name' => $name] + $options[$i];
            unset($options[$i]);
        }
        foreach ($options as $o) {
            if (in_array($o['id'], $used, true)) {
                $out[] = $o; // tên không trùng section mặc định: tên trùng đã được ghép ở trên
            }
        }

        return $out;
    }

    /** Id option mà việc (cả việc đã xóa mềm) đang chọn ở field này. */
    private function used(int $fieldId): array
    {
        return DB::table('tasks')->whereNotNull('field_values')
            ->selectRaw('DISTINCT JSON_UNQUOTE(JSON_EXTRACT(field_values, ?)) AS v', ['$."'.$fieldId.'"'])
            ->pluck('v')->filter()->values()->all();
    }

    public function down(): void {}
};
