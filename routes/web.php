<?php

use App\Http\Controllers\MockupController;
use Illuminate\Support\Facades\Route;

// UI mockup: static Blade screens with synthetic data, no database, no login.
Route::redirect('/', '/schedule'); // khách bị chuyển sang đăng nhập (UC02)
Route::prefix('mockup')->group(function () {
    Route::get('/', [MockupController::class, 'index']);
    Route::get('/{screen}', [MockupController::class, 'show'])->where('screen', '[a-z-]+');
});

require __DIR__.'/auth.php';

// Each module keeps its routes in routes/modules/<module>.php (owner named at the top), so nobody edits this file.
foreach (glob(__DIR__.'/modules/*.php') as $module) {
    require $module;
}
