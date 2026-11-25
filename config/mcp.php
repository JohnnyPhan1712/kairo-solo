<?php

// Chỉ ghi khóa khác mặc định của laravel/mcp (các khóa còn lại gói tự gộp vào).
return [
    // Ứng dụng tự đăng ký (oauth/register) chỉ được chuyển về Claude (claude.ai, Claude Desktop, điện thoại) hoặc máy của người
    // dùng (Claude Code mở cổng localhost); mặc định của gói là '*' (mọi tên miền)
    'redirect_domains' => [
        'https://claude.ai',
        'https://claude.com',
        'http://localhost',
        'http://127.0.0.1',
    ],
];
