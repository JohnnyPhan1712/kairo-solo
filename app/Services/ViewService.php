<?php

namespace App\Services;

use App\Models\Project;
use App\Models\User;
use App\Models\View;
use App\Support\Embed;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Module Tổ chức việc (UC04.02, BR04.01): nguồn sự thật duy nhất cho quản lý tab view và luật cấu hình `views.config`.
 * Dùng chung cho web (ViewController) và MCP (Workstream 8): khóa dòng chủ, kiểm version (409), kiểm BR04.01 và lọc/kẹp config.
 */
class ViewService
{
    public const TYPES = ['list', 'board', 'timeline', 'calendar', 'page', 'documents', 'dashboard', 'messages', 'embed', 'meetings', 'timesheets', 'overview', 'workload'];

    public const SINGLE_TYPES = ['overview', 'dashboard', 'messages', 'meetings', 'timesheets', 'workload'];

    public const PROJECT_ONLY_TYPES = ['overview', 'timeline', 'messages', 'embed', 'timesheets', 'workload'];

    /**
     * Khóa được lưu trong config của tab (khóa khác bị bỏ): lọc, sort nhiều cấp, nhóm 2 tầng (kèm ẩn nhóm rỗng: hideEmpty,
     * subHideEmpty và ẩn tường minh theo view: hiddenGroups), cột, việc con, zoom, bố cục Documents, Page ghim;
     * board theo mục 9.4, timeline (cột bảng trái, tô màu), calendar (tô màu, thu hẹp cuối tuần), workload (BR05.02).
     */
    public const KEYS = ['quick', 'filters', 'sort', 'group', 'groupDir', 'subgroup', 'subgroupDir', 'hideEmpty', 'subHideEmpty', 'hiddenGroups', 'columns', 'nameW', 'totals', 'subTotals', 'subtasks', 'zoom', 'layout', 'page', 'board', 'timeline', 'calendar', 'workload', 'url'];

    /** Độ rộng cột kiểu Asana (px), khớp COL_MIN/COL_MAX, NAME_MIN/NAME_MAX của `resources/js/tasks/helpers.js`. */
    public const WIDTHS = ['col' => [80, 600], 'name' => [240, 800]];

    public const BAD_LINK = "That link doesn't seem to be working. Use a YouTube, Vimeo, Google Docs, Sheets or Slides, Figma, Canva, Loom or tldraw link.";

    public const STALE = 'Someone else changed these tabs. The latest tabs are loaded.';

    public const NESTED = [
        'board' => ['cardSize', 'colorColumns', 'wrapTaskName', 'subtasks', 'fields'],
        'timeline' => ['columns', 'colorBy', 'critical', 'baseline', 'showBaseline', 'autoSchedule', 'widths'],
        'calendar' => ['colorBy', 'narrowWeekends', 'subtasks'],
        'workload' => ['zoom', 'effort', 'compare', 'cost', 'sort'],
    ];

    /**
     * Luật của config một tab; `validated()` chỉ trả khóa có luật: mọi khóa trong KEYS và NESTED phải có một dòng ở đây
     * (kiểm tự động bởi `ViewConfigRulesTest`).
     */
    public static function configRules(string $prefix = ''): array
    {
        $p = $prefix;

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
            $p.'config.hiddenGroups' => ['nullable', 'array', 'max:200'],
            $p.'config.hiddenGroups.*' => ['string', 'max:100'],
            $p.'config.columns' => ['nullable', 'array', 'max:300'],
            $p.'config.columns.*.key' => ['required', 'string', 'max:40'],
            $p.'config.columns.*.show' => ['boolean'],
            // Độ rộng cột: số nguyên, đưa về trong khoảng WIDTHS ở sanitizeConfig() (tab cũ lưu 60–2000px vẫn lưu lại được)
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

    /** Thêm một tab sau tab `after` (không có thì ở cuối). Không kiểm version: hai người cùng thêm thì cả hai còn. */
    public function create(Project|User $owner, array $tab, ?string $after = null): Collection
    {
        return $this->change($owner, null, function (Collection $views) use ($tab, $after) {
            if ($views->contains(fn (View $v) => self::key($v) === $tab['id'])) {
                throw ValidationException::withMessages(['tab.id' => 'This tab already exists.']);
            }
            $at = $after !== null ? $views->search(fn (View $v) => self::key($v) === $after) : false;
            $views->splice($at === false ? $views->count() : $at + 1, 0, [new View([
                'name' => $tab['name'],
                'type' => $tab['type'],
                'config' => $this->storedConfig($tab['id'], $tab['type'], $tab['config'] ?? []),
            ])]);

            return $views;
        });
    }

    /** Đổi tên, cấu hình (dự án: Save view; My tasks: mỗi khi đổi) hoặc đặt mặc định một tab; version lệch thì 409. */
    public function update(Project|User $owner, string $key, array $data, ?string $version = null): Collection
    {
        return $this->change($owner, $version, function (Collection $views) use ($key, $data) {
            $view = $this->findOrFail($views, $key);
            if (array_key_exists('name', $data)) {
                $view->name = $data['name'];
            }
            if (array_key_exists('config', $data)) {
                $view->config = $this->storedConfig($key, $view->type, $data['config'] ?? []);
            }
            if ($data['default'] ?? false) {
                foreach ($views as $v) { // không dùng each(): callback trả false là dừng
                    $v->is_default = $v === $view;
                }
            }

            return $views;
        });
    }

    /** Xóa một tab khỏi danh sách (giữ nguyên dữ liệu bên trong); version lệch thì 409. */
    public function delete(Project|User $owner, string $key, ?string $version = null): Collection
    {
        return $this->change($owner, $version, fn (Collection $views) => $views->reject(fn (View $v) => $v === $this->findOrFail($views, $key)));
    }

    /** Sắp lại thứ tự: `ids` phải gồm đúng các tab đang có, khác thì danh sách đã cũ (409). */
    public function reorder(Project|User $owner, array $ids, ?string $version = null): Collection
    {
        return $this->change($owner, $version, function (Collection $views) use ($ids) {
            $byKey = $views->keyBy(fn (View $v) => self::key($v));
            abort_unless($byKey->keys()->sort()->values()->all() === collect($ids)->sort()->values()->all(), 409, self::STALE);

            return collect($ids)->map(fn ($k) => $byKey[$k]);
        });
    }

    /** Đợt 19: kiểm link của tab Embed trước khi lưu, trả link nhúng để trang hiện ngay. */
    public function embedUrl(string $url): string
    {
        $src = Embed::src($url);

        return $src ?: throw ValidationException::withMessages(['url' => self::BAD_LINK]);
    }

    /** Tab tạo sẵn chưa có `key` trong config: khóa là loại của nó (như MyTasksService::tabs). */
    public static function key(View $v): string
    {
        return $v->config['key'] ?? $v->type;
    }

    /** Tìm tab của một nơi theo key (không thấy trả null; tiện cho MCP kiểm quyền và gộp lỗi 404). */
    public function findView(Project|User $owner, string $key): ?View
    {
        return $owner->views()->orderBy('position')->get()->first(fn (View $v) => self::key($v) === $key);
    }

    /** Config lưu: khóa của tab + các khóa đã định; tab khác Embed không giữ url. */
    public function storedConfig(string $key, string $type, array $config): array
    {
        return ['key' => $key] + Arr::except($this->sanitizeConfig($config), $type === 'embed' ? [] : ['url']);
    }

    /** Chỉ giữ các khóa đã định (KEYS, NESTED); cột chỉ giữ key, show, w; luật sort chỉ giữ key, dir; kẹp độ rộng theo WIDTHS. */
    public function sanitizeConfig(array $config): array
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
        if (is_array($config['hiddenGroups'] ?? null)) {
            $config['hiddenGroups'] = array_values(array_unique(array_filter(array_map('strval', $config['hiddenGroups']), fn ($x) => $x !== '')));
        }
        $clamp = fn (int $w, string $kind) => min(self::WIDTHS[$kind][1], max(self::WIDTHS[$kind][0], $w));
        if (is_array($config['columns'] ?? null)) {
            $config['columns'] = array_map(function ($c) use ($clamp) {
                $c = Arr::only($c, ['key', 'show', 'w']);
                if (isset($c['w'])) {
                    $c['w'] = $clamp((int) $c['w'], 'col');
                }

                return $c;
            }, $config['columns']);
        }
        if (isset($config['nameW'])) {
            $config['nameW'] = $clamp((int) $config['nameW'], 'name');
        }
        if (is_array($config['timeline']['widths'] ?? null)) {
            // chỉ Name và các cột của bảng Gantt (TL_COLUMNS ở resources/js/tasks/helpers.js)
            $widths = Arr::only($config['timeline']['widths'], ['name', 'dates', 'duration', 'blockedBy', 'blocking']);
            $config['timeline']['widths'] = array_map(fn ($w) => $clamp((int) $w, 'col'), Arr::except($widths, 'name'))
                + (isset($widths['name']) ? ['name' => $clamp((int) $widths['name'], 'name')] : []);
        }

        return $config;
    }

    /**
     * Khóa dòng chủ của các tab (dự án hoặc người dùng) để thay đổi cùng nơi đi lần lượt, kiểm version, cho $edit sửa danh
     * sách (model View theo thứ tự), kiểm BR04.01 rồi lưu: chỉ ghi dòng đổi, xóa dòng bị bỏ. Trả danh sách View đã lưu.
     */
    private function change(Project|User $owner, ?string $version, callable $edit): Collection
    {
        $project = $owner instanceof Project ? $owner : null;

        DB::transaction(function () use ($owner, $project, $version, $edit) {
            $owner->newQuery()->whereKey($owner->getKey())->lockForUpdate()->first();
            $before = $owner->views()->orderBy('position')->get();
            abort_if($version !== null && $version !== MyTasksService::version($before), 409, self::STALE);
            $views = $edit(collect($before->all()))->values();
            $this->check($views, $project);

            $before->reject(fn (View $v) => $views->contains(fn (View $x) => $x === $v))->each->delete();
            // một tab mặc định mỗi chủ (khóa duy nhất, D5): không còn thì List đầu tiên; ghi các dòng bỏ cờ trước dòng đặt cờ
            if (! $views->contains(fn (View $v) => $v->is_default)) {
                $views->firstWhere('type', 'list')->is_default = true;
            }
            foreach ($views->sortBy(fn (View $v) => (int) $v->is_default) as $i => $v) {
                $v->position = $i;
                $owner->views()->save($v);
            }
        });

        return $owner->views()->orderBy('position')->get();
    }

    /** BR04.01: luôn còn một List; Overview, Dashboard, Messages, Meetings, Timesheets, Workload tối đa một; Overview, Timeline, Messages, Embed, Timesheets, Workload chỉ ở dự án; Embed chỉ giữ link nhúng được. */
    private function check(Collection $views, ?Project $project): void
    {
        $types = $views->pluck('type');
        $problem = match (true) {
            ! $types->contains('list') => 'Keep at least one List tab.',
            $types->filter(fn ($t) => in_array($t, self::SINGLE_TYPES, true))->duplicates()->isNotEmpty() => 'There can be only one Overview, Dashboard, Messages, Meetings, Timesheets and Workload tab.',
            ! $project && $types->intersect(self::PROJECT_ONLY_TYPES)->isNotEmpty() => 'Overview, Gantt, Messages, Embed, Timesheets and Workload are project tabs.',
            $views->contains(fn (View $v) => $v->type === 'embed' && filled($v->config['url'] ?? null) && ! Embed::src($v->config['url'])) => self::BAD_LINK,
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['tabs' => $problem]);
        }
    }

    private function findOrFail(Collection $views, string $key): View
    {
        return $views->first(fn (View $v) => self::key($v) === $key) ?? abort(404);
    }
}
