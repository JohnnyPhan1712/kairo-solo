<?php

// Ô tìm kiếm trên thanh trên (việc và dự án mình thấy được).
//   GET  /search?q=

use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/search', SearchController::class)->name('search');
});
