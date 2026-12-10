<?php

use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::post('/webhook', WebhookController::class);

Route::view('/max/mini-app', 'max.mini-app')->name('max.mini-app');
Route::view('/max/mini-app/records', 'max.mini-app')->name('max.mini-app.records');

Route::post('/search_auto', function () {
    return response('OK', 200);
});
