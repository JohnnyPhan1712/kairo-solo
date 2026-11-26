<?php

namespace App\Providers;

use App\Jobs\PushGoogleCalendar;
use App\Models;
use App\Services\AuditService;
use App\View\Composers\AppShellComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Routing\Events\RouteMatched;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(AuditService::class); // giữ lô đang mở trong một request
        Passport::$deviceCodeGrantEnabled = false; // MCP chỉ dùng authorization code, không cần đăng nhập bằng mã thiết bị
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Rà soát P2: Project::roleOf nhớ vai trò trong một request; quên khi sang request mới hoặc thành viên đổi
        Models\Project::forgetRoles();
        Event::listen(RouteMatched::class, fn () => Models\Project::forgetRoles());
        Event::listen(JobProcessing::class, fn () => Models\Project::forgetRoles()); // queue worker sống lâu (P4)
        Models\ProjectMember::saved(fn () => Models\Project::forgetRoles());
        Models\ProjectMember::deleted(fn () => Models\Project::forgetRoles());

        // 2026-11-27, Google Calendar chiều ra: Due, Planned có giờ đổi thì ghi lại lịch chính (job bỏ qua người chưa bật)
        Models\TimeBlock::saved(fn (Models\TimeBlock $b) => PushGoogleCalendar::for($b->user_id));
        Models\TimeBlock::deleted(fn (Models\TimeBlock $b) => PushGoogleCalendar::for($b->user_id));
        Models\Task::saved(function (Models\Task $t) {
            // khối giờ chỉ của người phụ trách (BR30) nên báo người phụ trách là đủ
            if ($t->wasRecentlyCreated || $t->wasChanged(['title', 'due_at', 'status', 'assignee_id', 'project_id', 'deleted_at'])) {
                PushGoogleCalendar::for($t->assignee_id);
                $t->wasChanged('assignee_id') && PushGoogleCalendar::for($t->getOriginal('assignee_id'));
            }
        });
        Models\Task::deleted(fn (Models\Task $t) => PushGoogleCalendar::for($t->assignee_id)); // vào Trash, xóa hẳn

        // Rà soát H1: dữ liệu khung trang tính ở composer, Blade không gọi service
        View::composer('components.app-shell', AppShellComposer::class);

        // MCP: chìa khóa 1 giờ tự gia hạn; mỗi lần gia hạn cấp refresh token mới nên 90 ngày không dùng thì phải Cho phép lại
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(90));
        Passport::authorizationView('mcp.authorize');
        Passport::defaultScopes(['mcp:use']); // ứng dụng không xin scope vẫn nhận mcp:use, nếu không /mcp (CheckToken) trả 403
        // Ứng dụng tự đăng ký 10 lần/phút mỗi IP; gọi tool 120 lần/phút mỗi (người dùng, ứng dụng)
        RateLimiter::for('mcp-register', fn (Request $r) => Limit::perMinute(10)->by($r->ip()));
        RateLimiter::for('mcp', fn (Request $r) => Limit::perMinute(120)->by($r->user()?->id.'|'.$r->user()?->token()?->oauth_client_id));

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
