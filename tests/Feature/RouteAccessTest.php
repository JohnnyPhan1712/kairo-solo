<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Mọi route cần đăng nhập phải có middleware auth (rà soát cuối giai đoạn 4: routes/modules/documents.php từng thiếu).
 * Route công khai phải nằm trong danh sách dưới, kèm lý do (theo URI, hoặc "PHƯƠNG THỨC uri" khi chỉ một phương thức công khai).
 */
class RouteAccessTest extends TestCase
{
    const PUBLIC = [
        '/',                       // chuyển sang /schedule, khách bị chuyển tiếp sang đăng nhập
        'login', 'login/check', 'register', 'forgot-password', 'reset-password', 'reset-password/{token}', // middleware guest; register, login/check 404 khi tắt đăng ký
        'invitations/{token}',     // UC03.04: khách xem lời mời rồi đăng nhập hoặc đăng ký
        'webhooks/inbound-email', 'webhooks/inbound-email/mime', // UC13.08: xác thực chữ ký Mailgun
        'POST mcp-uploads/{token}', // MCP create_upload_link: link ký dùng một lần, kiểm quyền trong controller
        'ical/{user}/{token}.ics', // BR13.09: ứng dụng lịch ngoài, xác thực bằng token trong link
        'up', 'storage/{path}',    // của Laravel
        'POST oauth/token',        // MCP (Passport): ứng dụng đổi mã lấy chìa khóa, xác thực bằng mã và client
        'GET|HEAD oauth/authorize', // MCP (Passport): tự chuyển khách sang đăng nhập; POST/DELETE vẫn phải có auth
        'GET|HEAD mcp', 'DELETE mcp', // laravel/mcp: luôn trả 405, chỉ POST /mcp làm việc (có auth:api)
        // MCP (OAuth): Claude đọc thông tin máy chủ OAuth trước khi đăng nhập, rồi tự đăng ký (giới hạn 10 lần/phút)
        '.well-known/oauth-protected-resource', '.well-known/oauth-authorization-server',
        '.well-known/oauth-protected-resource/{path}', '.well-known/oauth-authorization-server/{path}',
        'POST oauth/register',
    ];

    public function test_every_route_outside_the_public_list_requires_login(): void
    {
        $open = collect(Route::getRoutes()->getRoutes())
            ->reject(fn ($r) => in_array($r->uri(), self::PUBLIC, true) || in_array(implode('|', $r->methods()).' '.$r->uri(), self::PUBLIC, true))
            ->reject(fn ($r) => collect($r->gatherMiddleware())->contains(fn ($m) => $m === 'auth' || str_starts_with($m, 'auth:')))
            ->map(fn ($r) => implode('|', $r->methods()).' '.$r->uri())->values()->all();

        $this->assertSame([], $open);
    }

    // S1 (rà soát 2026-11-17): mockup tĩnh đã xóa hẳn, không còn màn nào mở công khai
    public function test_the_mockup_screens_are_gone(): void
    {
        $this->get('/mockup')->assertNotFound();
        $this->get('/mockup/my-tasks')->assertNotFound();
    }

    public function test_guests_get_401_from_document_routes(): void
    {
        $this->getJson('/documents')->assertUnauthorized();
        $this->postJson('/pages', ['title' => 'x'])->assertUnauthorized();
        $this->get('/attachments/1')->assertRedirect('/login');
    }
}
