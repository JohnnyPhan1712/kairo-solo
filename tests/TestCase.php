<?php

namespace Tests;

use App\Models\Field;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Dự án dựng như mẫu "Course project" cũ (bỏ khỏi mã 2026-11-05): người dùng tự lưu một mẫu có 4 section, 4 mốc rồi tạo dự
     * án từ mẫu đó, đúng luồng thật.
     */
    protected function courseProject(User $owner, string $name): Project
    {
        $template = $owner->projectTemplates()->firstOrCreate(['name' => 'Course project'], ['content' => [
            'section_id' => 's', 'points_id' => 'p', 'fields' => [], 'views' => [],
            'sections' => array_map(fn ($n) => Field::option($n), ['To do', 'In progress', 'Review', 'Done']),
            'milestones' => ['Topic approval', 'Midterm demo', 'Report submission', 'Final defense'],
        ]]);

        return app(ProjectService::class)->create($owner, $name, $template);
    }
}
