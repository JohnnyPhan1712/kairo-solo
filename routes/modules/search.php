<?php

// Ô tìm kiếm trên thanh trên (việc và dự án mình thấy được).
//   GET  /search?q=
//   GET  /search/results?q=&type= (trang kết quả, BR59)

use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/search', SearchController::class)->name('search');
    Route::get('/search/results', [SearchController::class, 'results'])->middleware('throttle:60,1,search')->name('search.results');
});
