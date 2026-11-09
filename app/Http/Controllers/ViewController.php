<?php

namespace App\Http\Controllers;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Tổ chức việc (UC12, BR11): tab view của My tasks hoặc của dự án.
 */
class ViewController extends Controller
{
    /**
     * Khóa được lưu trong config của tab (khóa khác bị bỏ): lọc, sort nhiều cấp, nhóm 2 tầng (kèm ẩn nhóm rỗng: hideEmpty,
     * subHideEmpty), cột, việc con, zoom, bố cục
     * Documents, Page ghim; board theo mục 9.4, timeline (cột bảng trái, tô màu), calendar (tô màu, thu hẹp cuối tuần).
     */
    private const KEYS = ['quick', 'filters', 'sort', 'group', 'groupDir', 'subgroup', 'subgroupDir', 'hideEmpty', 'subHideEmpty', 'columns', 'nameW', 'subtasks', 'zoom', 'layout', 'page', 'board', 'timeline', 'calendar'];

    /** Độ rộng cột kiểu Asana (px), khớp COL_MIN/COL_MAX, NAME_MIN/NAME_MAX của `tasks.js`. */
    private const WIDTHS = ['col' => [80, 600], 'name' => [240, 800]];

    private const NESTED = [
        'board' => ['cardSize', 'colorColumns', 'wrapTaskName', 'subtasks', 'fields'],
        'timeline' => ['columns', 'colorBy'],
        'calendar' => ['colorBy', 'narrowWeekends'],
    ];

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
            // validated() chỉ trả khóa có luật: mọi khóa trong KEYS phải có một dòng ở đây
            'tabs.*.config.quick' => ['nullable', 'array'],
            'tabs.*.config.filters' => ['nullable', 'array'],
            'tabs.*.config.sort' => ['nullable'], // mảng { key, dir }; tab cũ là chuỗi
            'tabs.*.config.sort.*.key' => ['required', 'string', 'max:40'],
            'tabs.*.config.sort.*.dir' => ['required', 'in:asc,desc'],
            'tabs.*.config.group' => ['nullable', 'string', 'max:40'],
            'tabs.*.config.subgroup' => ['nullable', 'string', 'max:40'],
            'tabs.*.config.layout' => ['nullable', 'in:grid,list'],
            'tabs.*.config.page' => ['nullable', 'integer'],
            'tabs.*.config.zoom' => ['nullable', 'in:day,week,month'],
            'tabs.*.config.subtasks' => ['nullable', 'in:collapsed,expanded'],
            'tabs.*.config.groupDir' => ['nullable', 'in:custom,asc,desc'],
            'tabs.*.config.subgroupDir' => ['nullable', 'in:custom,asc,desc'],
            'tabs.*.config.hideEmpty' => ['boolean'],
            'tabs.*.config.subHideEmpty' => ['boolean'],
            'tabs.*.config.columns' => ['nullable', 'array', 'max:300'],
            'tabs.*.config.columns.*.key' => ['required', 'string', 'max:40'],
            'tabs.*.config.columns.*.show' => ['boolean'],
            // Độ rộng cột: số nguyên, đưa về trong khoảng WIDTHS ở config() (tab cũ lưu 60–2000px vẫn lưu lại được)
            'tabs.*.config.columns.*.w' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'tabs.*.config.nameW' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'tabs.*.config.board' => ['nullable', 'array'],
            'tabs.*.config.board.cardSize' => ['nullable', 'in:small,medium,large'],
            'tabs.*.config.board.colorColumns' => ['boolean'],
            'tabs.*.config.board.wrapTaskName' => ['boolean'],
            'tabs.*.config.board.subtasks' => ['nullable', 'in:collapsed,expanded'],
            'tabs.*.config.board.fields' => ['nullable', 'array', 'max:300'],
            'tabs.*.config.board.fields.*.key' => ['required', 'string', 'max:40'],
            'tabs.*.config.board.fields.*.show' => ['boolean'],
            'tabs.*.config.timeline' => ['nullable', 'array'],
            'tabs.*.config.timeline.columns' => ['nullable', 'array', 'max:10'],
            'tabs.*.config.timeline.columns.*.key' => ['required', 'string', 'max:40'],
            'tabs.*.config.timeline.columns.*.show' => ['boolean'],
            'tabs.*.config.timeline.colorBy' => ['nullable', 'string', 'max:40'], // '' = Theme color (màu dự án)
            'tabs.*.config.calendar' => ['nullable', 'array'],
            'tabs.*.config.calendar.colorBy' => ['nullable', 'string', 'max:40'],
            'tabs.*.config.calendar.narrowWeekends' => ['boolean'],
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
                    'config' => ['key' => $tab['id']] + $this->config($tab['config'] ?? []),
                    'position' => $i,
                    'is_default' => $tab['id'] === ($data['def'] ?? null),
                ]);
            }
        });

        return response()->noContent();
    }

    /** Chỉ giữ các khóa đã định (KEYS, NESTED); cột chỉ giữ key, show, w; luật sort chỉ giữ key, dir. */
    private function config(array $config): array
    {
        $config = Arr::only($config, self::KEYS);
        foreach (self::NESTED as $key => $keys) {
            if (is_array($config[$key] ?? null)) {
                $config[$key] = Arr::only($config[$key], $keys);
            }
        }
        if (is_array($config['sort'] ?? null)) {
            $config['sort'] = array_map(fn ($r) => Arr::only($r, ['key', 'dir']), $config['sort']);
        }
        $clamp = fn (int $w, string $kind) => min(self::WIDTHS[$kind][1], max(self::WIDTHS[$kind][0], $w));
        if (is_array($config['columns'] ?? null)) {
            $config['columns'] = array_map(function ($c) use ($clamp) {
                $c = Arr::only($c, ['key', 'show', 'w']);
                if (isset($c['w'])) {
                    $c['w'] = $clamp($c['w'], 'col');
                }

                return $c;
            }, $config['columns']);
        }
        if (isset($config['nameW'])) {
            $config['nameW'] = $clamp($config['nameW'], 'name');
        }

        return $config;
    }
}
