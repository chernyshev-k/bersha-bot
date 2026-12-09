<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use Revolution\Google\Sheets\Facades\Sheets;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\TestController;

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

Route::post('/search_auto', function() {
    return response('OK', 200);
});

Route::get('/test2', function() {
    /*$rows = Sheets::spreadsheet(env('POST_SPREADSHEET_ID'))->sheet('Лист1')->all();
    foreach ($rows as $row) {
        if (!empty($row[3]) && stripos($row[3], '578') !== false) {
            print_r($row);
        }
    }*/
    $token = 'UntK7wMiDpXB5GZU9JexopoLf7AbnCbqZEVgDLVKbEgKKGHvB';
    $request = Http::withHeaders([
        'accept' => 'application/json',
        'Content-Type' => 'multipart/form-data',
    ])->post('https://smarty.mail.ru/api/v1/objects/detect?oauth_token=' . $token . '&oauth_provider=mcs');
    print_r($request->body());
});

Route::get('/test', [TestController::class, 'index']);

