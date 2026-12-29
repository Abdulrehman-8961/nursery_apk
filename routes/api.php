<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\MobileController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Versioned mobile API used by the Flutter app.
Route::prefix('v1')->group(base_path('routes/api_v1.php'));

Route::prefix('mobile')->group(function () {
    Route::post('/login', [MobileController::class, 'login']);
    Route::post('/register', [MobileController::class, 'register'])->middleware(['bot.check:register', 'signup.limit']);
    Route::post('/forgot-password', [MobileController::class, 'forgotPassword'])->middleware('bot.check:forgot');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [MobileController::class, 'logout']);
        Route::get('/me', [MobileController::class, 'me']);
        Route::get('/bootstrap', [MobileController::class, 'bootstrap']);
        Route::get('/dashboard', [MobileController::class, 'dashboard']);
        Route::get('/home', [MobileController::class, 'home']);
        Route::get('/modules', [MobileController::class, 'modules']);
        Route::get('/sections', [MobileController::class, 'sections']);
        Route::get('/sections/{section}', [MobileController::class, 'section']);
        Route::get('/pages/{page}', [MobileController::class, 'page']);
        Route::get('/operations', [MobileController::class, 'operationsOverview']);
        Route::get('/finance', [MobileController::class, 'finance']);
        Route::get('/children-records/{section}', [MobileController::class, 'childRecordSection']);

        Route::get('/rooms', [MobileController::class, 'rooms']);
        Route::post('/rooms', [MobileController::class, 'storeRoom']);
        Route::put('/rooms/{room}', [MobileController::class, 'updateRoom']);
        Route::delete('/rooms/{room}', [MobileController::class, 'destroyRoom']);

        Route::get('/children', [MobileController::class, 'children']);
        Route::post('/children', [MobileController::class, 'storeChild']);
        Route::get('/children/{child}', [MobileController::class, 'child']);
        Route::put('/children/{child}', [MobileController::class, 'updateChild']);
        Route::delete('/children/{child}', [MobileController::class, 'destroyChild']);

        Route::get('/staff', [MobileController::class, 'staff']);

        Route::get('/schedule/daily', [MobileController::class, 'dailySchedule']);
        Route::post('/schedule/daily/slots', [MobileController::class, 'storeDailyScheduleSlot']);
        Route::delete('/schedule/daily/slots/{slot}', [MobileController::class, 'destroyDailyScheduleSlot']);
        Route::get('/schedule/weekly', [MobileController::class, 'weeklyPlan']);

        Route::get('/stock/low-stock', [MobileController::class, 'lowStock']);
        Route::post('/stock/low-stock/items', [MobileController::class, 'storeLowStockItem']);
        Route::delete('/stock/low-stock/items/{item}', [MobileController::class, 'destroyLowStockItem']);

        Route::get('/lesson-plans', [MobileController::class, 'lessonPlans']);
        Route::get('/risk-assessment', [MobileController::class, 'riskAssessment']);

        Route::get('/logs/{module}', [MobileController::class, 'logs']);
        Route::post('/logs/{module}', [MobileController::class, 'storeLog']);
        Route::put('/logs/{module}/{id}', [MobileController::class, 'updateLog']);
        Route::delete('/logs/{module}/{id}', [MobileController::class, 'destroyLog']);
    });
});
