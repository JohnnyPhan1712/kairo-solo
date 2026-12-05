<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\View;
use App\Services\MyTasksService;
use App\Support\Embed;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Tổ chức việc (UC04.02, BR04.01): tab view của My tasks hoặc của dự án. Rà soát L3 (Đợt 18): mỗi request sửa một tab
 * (thêm, đổi tên/cấu hình/mặc định, xóa) hoặc thứ tự, kèm version của danh sách; lệch thì 409, không ghi đè người khác.
 */
class ViewController extends Controller
{
    /**
     * Khóa được lưu trong config của tab (khóa khác bị bỏ): lọc, sort nhiều cấp, nhóm 2 tầng (kèm ẩn nhóm rỗng: hideEmpty,
     * subHideEmpty), cột, việc con, zoom, bố cục
     * Documents, Page ghim; board theo mục 9.4, timeline (cột bảng trái, tô màu), calendar (tô màu, thu hẹp cuối tuần), workload (BR05.02).
     */
    private const KEYS = ['quick', 'filters', 'sort', 'group', 'groupDir', 'subgroup', 'subgroupDir', 'hideEmpty', 'subHideEmpty', 'columns', 'nameW', 'totals', 'subTotals', 'subtasks', 'zoom', 'layout', 'page', 'board', 'timeline', 'calendar', 'workload', 'url'];

    /** Độ rộng cột kiểu Asana (px), khớp COL_MIN/COL_MAX, NAME_MIN/NAME_MAX của `resources/js/tasks/helpers.js`. */
    private const WIDTHS = ['col' => [80, 600], 'name' => [240, 800]];

    private const BAD_LINK = "That link doesn't seem to be working. Use a YouTube, Vimeo, Google Docs, Sheets or Slides, Figma, Canva, Loom or tldraw link.";

    private const STALE = 'Someone else changed these tabs. The latest tabs are loaded.';

    private const NESTED = [
        'board' => ['cardSize', 'colorColumns', 'wrapTaskName', 'subtasks', 'fields'],
        'timeline' => ['columns', 'colorBy', 'critical', 'baseline', 'showBaseline', 'autoSchedule', 'widths'],
        'calendar' => ['colorBy', 'narrowWeekends', 'subtasks'],
        'workload' => ['zoom', 'effort', 'compare', 'cost', 'sort'],
    ];

    public function __construct(private MyTasksService $state) {}

    /** Thêm một tab sau tab `after` (không có thì ở cuối). Không kiểm version: hai người cùng thêm thì cả hai còn. */
    public function store(Request $request)
    {
        $data = $request->validate($this->configRules('tab.') + [
            'scope' => ['required', 'string', 'max:20'],
            'tab.id' => ['required', 'string', 'max:40'],
            'tab.type' => ['required', 'in:list,board,timeline,calendar,page,documents,dashboard,messages,embed,meetings,timesheets,overview,workload'],
            'tab.name' => ['required', 'string', 'max:255'],
            'after' => ['nullable', 'string', 'max:40'],
        ]);
        $tab = $data['tab'];

        return $this->change($request, $data['scope'], null, function (Collection $views) use ($tab, $data) {
            if ($views->contains(fn ($v) => $this->key($v) === $tab['id'])) {
                throw ValidationException::withMessages(['tab.id' => 'This tab already exists.']);
            }
            $at = isset($data['after']) ? $views->search(fn ($v) => $this->key($v) === $data['after']) : false;
            $views->splice($at === false ? $views->count() : $at + 1, 0, [new View([
                'name' => $tab['name'], 'type' => $tab['type'], 'config' => $this->stored($tab['id'], $tab['type'], $tab['config'] ?? []),
            ])]);

            return $views;
        });
    }

    /** Đổi tên, cấu hình (dự án: Save view; My tasks: mỗi khi đổi) hoặc đặt mặc định một tab; version lệch thì 409. */
    public function update(Request $request, string $key)
    {
        $data = $request->validate($this->configRules('') + [
            'scope' => ['required', 'string', 'max:20'],
            'name' => ['sometimes', 'string', 'max:255'],
            'default' => ['boolean'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);

        return $this->change($request, $data['scope'], $data['version'] ?? null, function (Collection $views) use ($key, $data, $request) {
            $view = $this->find($views, $key);
            $view->name = $data['name'] ?? $view->name;
            if ($request->has('config')) {
                $view->config = $this->stored($key, $view->type, $data['config'] ?? []);
            }
            if ($data['default'] ?? false) {
                foreach ($views as $v) { // không dùng each(): callback trả false là dừng
                    $v->is_default = $v === $view;
                }
            }

            return $views;
        });
    }

    public function destroy(Request $request, string $key)
    {
        $data = $request->validate(['scope' => ['required', 'string', 'max:20'], 'version' => ['nullable', 'string', 'max:40']]);

        return $this->change($request, $data['scope'], $data['version'] ?? null,
            fn (Collection $views) => $views->reject(fn ($v) => $v === $this->find($views, $key)));
    }

    /** Sắp lại thứ tự: `ids` phải gồm đúng các tab đang có, khác thì trình duyệt cầm danh sách cũ (409). */
    public function order(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:20'],
            'ids' => ['required', 'array', 'max:40'],
            'ids.*' => ['string', 'max:40', 'distinct'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);

        return $this->change($request, $data['scope'], $data['version'] ?? null, function (Collection $views) use ($data) {
            $byKey = $views->keyBy(fn ($v) => $this->key($v));
            abort_unless($byKey->keys()->sort()->values()->all() === collect($data['ids'])->sort()->values()->all(), 409, self::STALE);

            return collect($data['ids'])->map(fn ($k) => $byKey[$k]);
        });
    }

    /** Đợt 19: kiểm link của tab Embed trước khi lưu, trả link nhúng để trang hiện ngay. */
    public function embed(Request $request)
    {
        $src = Embed::src($request->validate(['url' => ['required', 'string', 'max:2048']])['url']);

        return $src ? ['src' => $src] : throw ValidationException::withMessages(['url' => self::BAD_LINK]);
    }

    /**
     * Khóa dòng chủ của các tab (dự án hoặc người dùng) để thay đổi cùng nơi đi lần lượt, kiểm version, cho $edit sửa danh
     * sách (model View theo thứ tự), kiểm BR04.01 rồi lưu: chỉ ghi dòng đổi, xóa dòng bị bỏ. Trả danh sách mới kèm version.
     */
    private function change(Request $request, string $scope, ?string $version, callable $edit)
    {
        $project = $scope === 'my' ? null : Project::findOrFail($scope);
        $project && $this->authorize('edit', $project);
        $owner = $project ?? $request->user();

        DB::transaction(function () use ($owner, $project, $version, $edit) {
            $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->first();
            $before = $owner->views()->orderBy('position')->get();
            abort_if($version !== null && $version !== MyTasksService::version($before), 409, self::STALE);
            $views = $edit(collect($before->all()))->values();
            $this->check($views, $project);

            $before->reject(fn ($v) => $views->contains(fn ($x) => $x === $v))->each->delete();
            // một tab mặc định mỗi chủ (khóa duy nhất, D5): không còn thì List đầu tiên; ghi các dòng bỏ cờ trước dòng đặt cờ
            if (! $views->contains(fn ($v) => $v->is_default)) {
                $views->firstWhere('type', 'list')->is_default = true;
            }
            foreach ($views->sortBy(fn ($v) => (int) $v->is_default) as $i => $v) {
                $v->position = $i;
                $owner->views()->save($v);
            }
        });

        return response()->json($this->state->tabs($owner->views()->orderBy('position')->get()));
    }

    /** BR04.01: luôn còn một List; Overview, Dashboard, Messages, Meetings, Timesheets, Workload tối đa một; Overview, Timeline, Messages, Embed, Workload chỉ ở dự án; Embed chỉ giữ link nhúng được. */
    private function check(Collection $views, ?Project $project): void
    {
        $types = $views->pluck('type');
        $problem = match (true) {
            ! $types->contains('list') => 'Keep at least one List tab.',
            $types->filter(fn ($t) => in_array($t, ['overview', 'dashboard', 'messages', 'meetings', 'timesheets', 'workload']))->duplicates()->isNotEmpty() => 'There can be only one Overview, Dashboard, Messages, Meetings, Timesheets and Workload tab.',
            ! $project && $types->intersect(['overview', 'timeline', 'messages', 'embed', 'timesheets', 'workload'])->isNotEmpty() => 'Overview, Gantt, Messages, Embed, Timesheets and Workload are project tabs.',
            $views->contains(fn ($v) => $v->type === 'embed' && filled($v->config['url'] ?? null) && ! Embed::src($v->config['url'])) => self::BAD_LINK,
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['tabs' => $problem]);
        }
    }

    /** Tab tạo sẵn chưa có `key` trong config: khóa là loại của nó (như MyTasksService::tabs). */
    private function key(View $v): string
    {
        return $v->config['key'] ?? $v->type;
    }

    private function find(Collection $views, string $key): View
    {
        return $views->first(fn ($v) => $this->key($v) === $key) ?? abort(404);
    }

    /** Config lưu: khóa của tab + các khóa đã định; tab khác Embed không giữ url. */
    private function stored(string $key, string $type, array $config): array
    {
        return ['key' => $key] + Arr::except($this->config($config), $type === 'embed' ? [] : ['url']);
    }

    /** Luật của config một tab; validated() chỉ trả khóa có luật: mọi khóa trong KEYS phải có một dòng ở đây. */
    private function configRules(string $p): array
    {
        return [
            $p.'config' => ['nullable', 'array'],
            $p.'config.quick' => ['nullable', 'array'],
            $p.'config.filters' => ['nullable', 'array'],
            $p.'config.sort' => ['nullable'], // mảng { key, dir }; tab cũ là chuỗi
            $p.'config.sort.*.key' => ['required', 'string', 'max:40'],
            $p.'config.sort.*.dir' => ['required', 'in:asc,desc'],
            $p.'config.group' => ['nullable', 'string', 'max:40'],
            $p.'config.subgroup' => ['nullable', 'string', 'max:40'],
            $p.'config.layout' => ['nullable', 'in:grid,list'],
            $p.'config.page' => ['nullable', 'integer'],
            $p.'config.zoom' => ['nullable', 'in:day,week,month,quarter,half,year'],
            $p.'config.subtasks' => ['nullable', 'in:collapsed,expanded'],
            $p.'config.groupDir' => ['nullable', 'in:custom,asc,desc'],
            $p.'config.subgroupDir' => ['nullable', 'in:custom,asc,desc'],
            $p.'config.hideEmpty' => ['boolean'],
            $p.'config.subHideEmpty' => ['boolean'],
            $p.'config.columns' => ['nullable', 'array', 'max:300'],
            $p.'config.columns.*.key' => ['required', 'string', 'max:40'],
            $p.'config.columns.*.show' => ['boolean'],
            // Độ rộng cột: số nguyên, đưa về trong khoảng WIDTHS ở config() (tab cũ lưu 60–2000px vẫn lưu lại được)
            $p.'config.columns.*.w' => ['nullable', 'integer', 'min:1', 'max:100000'],
            $p.'config.nameW' => ['nullable', 'integer', 'min:1', 'max:100000'],
            // Dòng tổng ở hàng Add task: cách tính theo cột (estimate, actual, id field số), Hide subtask totals
            $p.'config.totals' => ['nullable', 'array', 'max:300'],
            $p.'config.totals.*' => ['in:none,sum,avg,count,min,max'],
            $p.'config.subTotals' => ['boolean'],
            $p.'config.board' => ['nullable', 'array'],
            $p.'config.board.cardSize' => ['nullable', 'in:small,medium,large'],
            $p.'config.board.colorColumns' => ['boolean'],
            $p.'config.board.wrapTaskName' => ['boolean'],
            $p.'config.board.subtasks' => ['nullable', 'in:collapsed,expanded'],
            $p.'config.board.fields' => ['nullable', 'array', 'max:300'],
            $p.'config.board.fields.*.key' => ['required', 'string', 'max:40'],
            $p.'config.board.fields.*.show' => ['boolean'],
            $p.'config.timeline' => ['nullable', 'array'],
            $p.'config.timeline.columns' => ['nullable', 'array', 'max:10'],
            $p.'config.timeline.columns.*.key' => ['required', 'string', 'max:40'],
            $p.'config.timeline.columns.*.show' => ['boolean'],
            $p.'config.timeline.colorBy' => ['nullable', 'string', 'max:40'], // '' = Theme color (màu dự án)
            $p.'config.timeline.critical' => ['boolean'], // G3: Highlight critical path
            $p.'config.timeline.baseline' => ['nullable', 'date_format:Y-m-d'], // G4: ngày của baseline (GET /projects/{project}/baseline)
            $p.'config.timeline.showBaseline' => ['boolean'],
            $p.'config.timeline.autoSchedule' => ['boolean'], // G5: Auto-schedule tasks
            $p.'config.timeline.widths' => ['nullable', 'array', 'max:10'], // độ rộng Name (khóa name) và từng cột của Gantt
            $p.'config.timeline.widths.*' => ['integer', 'min:1', 'max:100000'],
            $p.'config.calendar' => ['nullable', 'array'],
            $p.'config.calendar.colorBy' => ['nullable', 'string', 'max:40'],
            $p.'config.calendar.narrowWeekends' => ['boolean'],
            $p.'config.calendar.subtasks' => ['boolean'],
            $p.'config.workload' => ['nullable', 'array'],
            $p.'config.workload.zoom' => ['nullable', 'in:large,small,week,month'],
            $p.'config.workload.effort' => ['nullable', 'in:estimate,count,actual'],
            $p.'config.workload.compare' => ['boolean'],
            $p.'config.workload.cost' => ['boolean'],
            $p.'config.workload.sort' => ['nullable', 'in:name'],
            $p.'config.url' => ['nullable', 'string', 'max:2048'], // Đợt 19: link gốc của tab Embed
        ];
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
        if (is_array($config['timeline']['widths'] ?? null)) {
            // chỉ Name và các cột của bảng Gantt (TL_COLUMNS ở resources/js/tasks/helpers.js)
            $widths = Arr::only($config['timeline']['widths'], ['name', 'dates', 'duration', 'blockedBy', 'blocking']);
            $config['timeline']['widths'] = array_map(fn ($w) => $clamp($w, 'col'), Arr::except($widths, 'name'))
                + (isset($widths['name']) ? ['name' => $clamp($widths['name'], 'name')] : []);
        }

        return $config;
    }
}
