<?php

namespace App\Providers;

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
