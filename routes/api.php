<?php

use App\Http\Controllers\MaxMiniAppController;
use App\Http\Middleware\ValidateMaxInitData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('max/mini-app')->middleware([ValidateMaxInitData::class, 'throttle:20,1'])->group(function () {
    Route::post('/auth', [MaxMiniAppController::class, 'auth'])->name('max.mini-app.auth');
    Route::post('/search', [MaxMiniAppController::class, 'search'])->name('max.mini-app.search');
    Route::post('/records', [MaxMiniAppController::class, 'records'])->name('max.mini-app.records-data');
});
