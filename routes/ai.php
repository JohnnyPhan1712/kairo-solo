<?php

use App\Http\Middleware\EnsureAccountActive;
use App\Mcp\Servers\KairoServer;
use Laravel\Mcp\Facades\Mcp;

// MCP (2026-11-25): gói laravel/mcp tự nạp file này, ngoài nhóm web; agent đăng nhập bằng OAuth (Passport, guard api)
Mcp::web('/mcp', KairoServer::class)->middleware(['auth:api', EnsureAccountActive::class]);
