<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Mcp\Servers\KairoServer;
use Illuminate\Support\Facades\Route;
use Laravel\Mcp\Facades\Mcp;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;
use Laravel\Passport\Http\Middleware\CheckToken;

// MCP (2026-11-25): gói laravel/mcp tự nạp file này, ngoài nhóm web; agent đăng nhập bằng OAuth (Passport, guard api)

// .well-known (Claude tìm máy chủ OAuth) không giới hạn; tự đăng ký đăng ký riêng để gắn throttle
Mcp::oauthRoutes(registration: false);
Route::post('oauth/register', OAuthRegisterController::class)->name('mcp.oauth.register')->middleware('throttle:mcp-register');

// CheckToken mcp:use: chìa phải được cấp cho MCP (phòng khi sau này có route auth:api khác)
Mcp::web('/mcp', KairoServer::class)->middleware(['auth:api', CheckToken::using('mcp:use'), EnsureAccountActive::class, 'throttle:mcp']);
