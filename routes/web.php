<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/my-tasks'); // khách bị chuyển sang đăng nhập (UC01.02)

require __DIR__.'/auth.php';

// Each module keeps its routes in routes/modules/<module>.php (owner named at the top), so nobody edits this file.
foreach (glob(__DIR__.'/modules/*.php') as $module) {
    require $module;
}
