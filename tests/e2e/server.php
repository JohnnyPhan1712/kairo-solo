<?php

// Router cho `php -S` (artisan serve không truyền DB_DATABASE sang tiến trình con).
chdir(__DIR__.'/../../public');

return require __DIR__.'/../../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
