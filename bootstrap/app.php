<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [\App\Http\Middleware\EnsureAccountActive::class, \App\Http\Middleware\EnsurePasswordChanged::class, \App\Http\Middleware\NoStoreHtml::class]);
        $middleware->alias(['admin' => \App\Http\Middleware\EnsureUserIsAdmin::class, 'settings' => \App\Http\Middleware\SettingsPage::class]);
        // Nội dung page là JSON của editor: khoảng trắng ở đầu, cuối mỗi đoạn chữ là nội dung thật ("intro " trước chữ đậm)
        $middleware->trimStrings(except: [fn ($request) => $request->is('pages', 'pages/*') && $request->has('content')]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
