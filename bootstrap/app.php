<?php

use App\Http\Middleware\AttachSyncStamps;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\NoStoreHtml;
use App\Http\Middleware\SettingsPage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\Middleware\AuthenticateSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // AuthenticateSession: phiên mang dấu mật khẩu cũ thì bị đăng xuất (Log out other sessions, đổi mật khẩu ở máy khác)
        $middleware->web(append: [AuthenticateSession::class, EnsureAccountActive::class, EnsurePasswordChanged::class, NoStoreHtml::class, AttachSyncStamps::class]);
        $middleware->alias(['admin' => EnsureUserIsAdmin::class, 'settings' => SettingsPage::class]);
        // Nội dung page là JSON của editor: khoảng trắng ở đầu, cuối mỗi đoạn chữ là nội dung thật ("intro " trước chữ đậm)
        // body-mime: thư gốc phải giữ nguyên byte để kiểm chữ ký DKIM (BR13.11)
        $middleware->trimStrings(except: ['body-mime', fn ($request) => $request->is('pages', 'pages/*') && $request->has('content')]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
