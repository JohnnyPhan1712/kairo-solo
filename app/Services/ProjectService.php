<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Support\Facades\DB;

/**
 * Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến.
 */
class ProjectService
{
    // BR35: mẫu cố định trong mã
    const TEMPLATES = [
        'blank' => ['sections' => ['Untitled section'], 'milestones' => []],
        'course' => [
            'sections' => ['To do', 'In progress', 'Review', 'Done'],
            'milestones' => ['Topic approval', 'Midterm demo', 'Report submission', 'Final defense'],
        ],
    ];

    /** UC15: tạo dự án, người tạo là Chủ dự án, kèm field và tab mặc định. */
    public function create(User $owner, string $name, string $template = 'blank'): Project
    {
        $tpl = self::TEMPLATES[$template];

        return DB::transaction(function () use ($owner, $name, $tpl) {
            $project = Project::create(['name' => $name]);
            $project->members()->create(['user_id' => $owner->id, 'role' => ProjectMember::OWNER]);
            $section = $project->fields()->create(Field::section($tpl['sections']));
            $project->fields()->create(Field::storyPoints());
            $project->views()->createMany(View::defaults(View::PROJECT));

            foreach ($tpl['milestones'] as $i => $title) {
                $project->tasks()->create([
                    'creator_id' => $owner->id,
                    'title' => $title,
                    'status' => Task::TODO,
                    'is_milestone' => true,
                    'position' => $i + 1,
                    'field_values' => [$section->id => $section->options[0]['id']],
                ]);
            }

            return $project;
        });
    }
}
