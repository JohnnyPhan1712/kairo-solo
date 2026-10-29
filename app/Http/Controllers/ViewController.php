<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Tổ chức việc (UC12, BR11): tab view của My tasks hoặc của dự án.
 */
class ViewController extends Controller
{
    /**
     * Lưu cả danh sách tab của một nơi: My tasks gọi mỗi khi đổi, dự án gọi khi Biên tập trở lên bấm Save view.
     * ponytail: thay cả danh sách, người lưu sau thắng; đổi sang sửa từng tab nếu nhiều người cùng sửa tab của một dự án.
     */
    public function sync(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:20'],
            'tabs' => ['required', 'array', 'min:1', 'max:40'],
            'tabs.*.id' => ['required', 'string', 'max:40', 'distinct'],
            'tabs.*.type' => ['required', 'in:list,board,timeline,calendar,page,documents,dashboard,messages'],
            'tabs.*.name' => ['required', 'string', 'max:255'],
            'tabs.*.config' => ['nullable', 'array'],
            'def' => ['nullable', 'string', 'max:40'],
        ]);
        $project = $data['scope'] === 'my' ? null : Project::findOrFail($data['scope']);
        abort_if($project && ! $project->isEditableBy($request->user()), 403);

        // BR11: luôn còn một List; Dashboard, Messages tối đa một; Timeline, Messages chỉ ở dự án
        $types = collect($data['tabs'])->pluck('type');
        $problem = match (true) {
            ! $types->contains('list') => 'Keep at least one List tab.',
            $types->filter(fn ($t) => in_array($t, ['dashboard', 'messages']))->duplicates()->isNotEmpty() => 'There can be only one Dashboard and one Messages tab.',
            ! $project && $types->intersect(['timeline', 'messages'])->isNotEmpty() => 'Timeline and Messages are project tabs.',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['tabs' => $problem]);
        }

        $owner = $project ?? $request->user();
        DB::transaction(function () use ($owner, $data) {
            $owner->views()->delete();
            foreach ($data['tabs'] as $i => $tab) {
                $owner->views()->create([
                    'name' => $tab['name'],
                    'type' => $tab['type'],
                    'config' => ['key' => $tab['id']] + ($tab['config'] ?? []),
                    'position' => $i,
                    'is_default' => $tab['id'] === ($data['def'] ?? null),
                ]);
            }
        });

        return response()->noContent();
    }
}
