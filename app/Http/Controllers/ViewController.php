<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\User;
use App\Services\MyTasksService;
use App\Services\ViewService;
use Illuminate\Http\Request;

/**
 * Module Tổ chức việc (UC04.02, BR04.01): tab view của My tasks hoặc của dự án. Logic nghiệp vụ, khóa dòng chủ,
 * kiểm version (409) và lọc config nằm ở `ViewService`.
 */
class ViewController extends Controller
{
    public function __construct(private ViewService $views, private MyTasksService $state) {}

    /** Thêm một tab sau tab `after` (không có thì ở cuối). Không kiểm version: hai người cùng thêm thì cả hai còn. */
    public function store(Request $request)
    {
        $data = $request->validate(ViewService::configRules('tab.') + [
            'scope' => ['required', 'string', 'max:20'],
            'tab.id' => ['required', 'string', 'max:40'],
            'tab.type' => ['required', 'in:'.implode(',', ViewService::TYPES)],
            'tab.name' => ['required', 'string', 'max:255'],
            'after' => ['nullable', 'string', 'max:40'],
        ]);
        $owner = $this->owner($request, $data['scope']);

        return response()->json($this->state->tabs($this->views->create($owner, $data['tab'], $data['after'] ?? null)));
    }

    /** Đổi tên, cấu hình (dự án: Save view; My tasks: mỗi khi đổi) hoặc đặt mặc định một tab; version lệch thì 409. */
    public function update(Request $request, string $key)
    {
        $data = $request->validate(ViewService::configRules('') + [
            'scope' => ['required', 'string', 'max:20'],
            'name' => ['sometimes', 'string', 'max:255'],
            'default' => ['boolean'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);
        $owner = $this->owner($request, $data['scope']);
        $patch = array_intersect_key($data, ['name' => 1, 'default' => 1]);
        if ($request->has('config')) {
            $patch['config'] = $data['config'] ?? [];
        }

        return response()->json($this->state->tabs($this->views->update($owner, $key, $patch, $data['version'] ?? null)));
    }

    public function destroy(Request $request, string $key)
    {
        $data = $request->validate(['scope' => ['required', 'string', 'max:20'], 'version' => ['nullable', 'string', 'max:40']]);
        $owner = $this->owner($request, $data['scope']);

        return response()->json($this->state->tabs($this->views->delete($owner, $key, $data['version'] ?? null)));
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
        $owner = $this->owner($request, $data['scope']);

        return response()->json($this->state->tabs($this->views->reorder($owner, $data['ids'], $data['version'] ?? null)));
    }

    /** Đợt 19: kiểm link của tab Embed trước khi lưu, trả link nhúng để trang hiện ngay. */
    public function embed(Request $request)
    {
        $url = $request->validate(['url' => ['required', 'string', 'max:2048']])['url'];

        return ['src' => $this->views->embedUrl($url)];
    }

    private function owner(Request $request, string $scope): Project|User
    {
        $project = $scope === 'my' ? null : Project::findOrFail($scope);
        $project && $this->authorize('edit', $project);

        return $project ?? $request->user();
    }
}
