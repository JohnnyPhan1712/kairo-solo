<?php

namespace App\Providers;

use App\Models;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditService::class); // giữ lô đang mở trong một request
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // attachments.attachable_type, audit_logs.auditable_type lưu tên ngắn
        Relation::enforceMorphMap([
            'user' => Models\User::class,
            'project' => Models\Project::class,
            'project_member' => Models\ProjectMember::class,
            'project_invitation' => Models\ProjectInvitation::class,
            'message' => Models\Message::class,
            'comment' => Models\Comment::class,
            'task' => Models\Task::class,
            'time_block' => Models\TimeBlock::class,
            'field' => Models\Field::class,
            'view' => Models\View::class,
            'page' => Models\Page::class,
            'attachment' => Models\Attachment::class,
            'calendar_source' => Models\CalendarSource::class,
        ]);
    }
}
