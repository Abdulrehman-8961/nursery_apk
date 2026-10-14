<?php

use App\Http\Controllers\Api\V1;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile API v1  (prefix: /api/v1, name: api.v1.*)
|--------------------------------------------------------------------------
| Responses use the envelope { success, message, data, errors }.
| Auth: "Authorization: Bearer {token}" from POST /auth/login.
| The older /api/mobile/* endpoints (routes/api.php) are kept for the existing app build.
*/

Route::middleware('api.json')->name('api.v1.')->group(function () {
    Route::middleware('throttle:api-auth')->prefix('auth')->group(function () {
        Route::post('/login', [V1\AuthController::class, 'login'])->name('auth.login');
        Route::post('/register', [V1\AuthController::class, 'register'])->name('auth.register');
        Route::post('/forgot-password', [V1\AuthController::class, 'forgotPassword'])->name('auth.forgot-password');
    });

    // Token required, but usable before the email is verified / while a nursery is blocked.
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [V1\AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [V1\AuthController::class, 'logoutAll'])->name('auth.logout-all');
        Route::post('/auth/email/resend', [V1\AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('auth.email.resend');
        Route::post('/devices', [V1\DeviceController::class, 'store'])->name('devices.store');
        Route::delete('/devices', [V1\DeviceController::class, 'destroy'])->name('devices.destroy');
    });

    // Full access: verified nursery/staff account with an active nursery (web 'verified' + 'nursery.subscription').
    Route::middleware(['auth:sanctum', 'api.access'])->group(function () {
        Route::get('/profile', [V1\ProfileController::class, 'show'])->name('profile.show');
        Route::put('/profile', [V1\ProfileController::class, 'update'])->name('profile.update');

        Route::get('/nursery', [V1\DashboardController::class, 'showNursery'])->name('nursery.show');
        Route::get('/bootstrap', [V1\DashboardController::class, 'bootstrap'])->name('bootstrap');
        Route::get('/home', [V1\DashboardController::class, 'home'])->name('home');
        Route::get('/operations', [V1\DashboardController::class, 'operations'])->name('operations');
        Route::get('/sections', [V1\DashboardController::class, 'sections'])->name('sections.index');
        Route::get('/sections/{section}', [V1\DashboardController::class, 'section'])->name('sections.show');
        Route::get('/pages/{page}', [V1\DashboardController::class, 'page'])->name('pages.show');
        Route::get('/child-records/{section}', [V1\DashboardController::class, 'childRecords'])->name('child-records.show');

        Route::get('/rooms', [V1\RoomController::class, 'index'])->name('rooms.index');
        Route::post('/rooms', [V1\RoomController::class, 'store'])->name('rooms.store');
        Route::get('/rooms/{room}', [V1\RoomController::class, 'show'])->name('rooms.show');
        Route::put('/rooms/{room}', [V1\RoomController::class, 'update'])->name('rooms.update');

        Route::get('/children', [V1\ChildController::class, 'index'])->name('children.index');
        Route::post('/children', [V1\ChildController::class, 'store'])->name('children.store');
        Route::get('/children/required-files/{file}/download', [V1\ChildController::class, 'downloadRequiredFile'])->name('children.required-files.download');
        Route::get('/children/{child}', [V1\ChildController::class, 'show'])->name('children.show');
        Route::get('/children/{child}/logs', [V1\LogController::class, 'childDay'])->name('children.logs');
        Route::put('/children/{child}', [V1\ChildController::class, 'update'])->name('children.update');
        Route::delete('/children/{child}', [V1\ChildController::class, 'destroy'])->name('children.destroy');

        Route::get('/logs/modules', [V1\LogController::class, 'modules'])->name('logs.modules');
        Route::post('/logs/sleeps/stop', [V1\LogController::class, 'stopSleep'])->name('logs.sleeps.stop');
        Route::post('/logs/incident-reports/{id}/close', [V1\LogController::class, 'closeIncident'])->whereNumber('id')->name('logs.incident-reports.close');
        Route::get('/logs/{module}', [V1\LogController::class, 'index'])->name('logs.index');
        Route::post('/logs/{module}', [V1\LogController::class, 'store'])->name('logs.store');
        Route::get('/logs/{module}/{id}', [V1\LogController::class, 'show'])->whereNumber('id')->name('logs.show');
        Route::put('/logs/{module}/{id}', [V1\LogController::class, 'update'])->whereNumber('id')->name('logs.update');
        Route::delete('/logs/{module}/{id}', [V1\LogController::class, 'destroy'])->whereNumber('id')->name('logs.destroy');

        Route::get('/labels', [V1\LabelController::class, 'index'])->name('labels.index');
        Route::get('/labels/{type}', [V1\LabelController::class, 'show'])->name('labels.show');

        Route::get('/staff', [V1\StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff-attendance', [V1\StaffAttendanceController::class, 'index'])->name('staff-attendance.index');
        Route::post('/staff-attendance', [V1\StaffAttendanceController::class, 'store'])->name('staff-attendance.store');
        Route::middleware('api.role:nursery')->group(function () {
            Route::post('/staff', [V1\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/invitations', [V1\StaffController::class, 'invitations'])->name('staff.invitations.index');
            Route::post('/staff/invitations', [V1\StaffController::class, 'invite'])->name('staff.invitations.store');
            Route::delete('/staff/invitations/{invitation}', [V1\StaffController::class, 'destroyInvitation'])->name('staff.invitations.destroy');
            Route::put('/staff/{staff}', [V1\StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{staff}', [V1\StaffController::class, 'destroy'])->name('staff.destroy');
        });
        Route::get('/staff/{staff}', [V1\StaffController::class, 'show'])->name('staff.show');

        Route::get('/schedule/daily', [V1\ScheduleController::class, 'daily'])->name('schedule.daily');
        Route::post('/schedule/daily/slots', [V1\ScheduleController::class, 'storeSlot'])->name('schedule.slots.store');
        Route::put('/schedule/daily/slots/{slot}', [V1\ScheduleController::class, 'updateSlot'])->name('schedule.slots.update');
        Route::delete('/schedule/daily/slots/{slot}', [V1\ScheduleController::class, 'destroySlot'])->name('schedule.slots.destroy');
        Route::get('/schedule/weekly', [V1\ScheduleController::class, 'weekly'])->name('schedule.weekly');
        Route::put('/schedule/weekly', [V1\ScheduleController::class, 'saveWeekly'])->name('schedule.weekly.save');

        Route::get('/risk-assessment', [V1\RiskAssessmentController::class, 'index'])->name('risk-assessment.index');
        Route::post('/risk-assessment/{type}', [V1\RiskAssessmentController::class, 'check'])->whereIn('type', ['weekly', 'daily'])->name('risk-assessment.check');

        Route::get('/lesson-plans', [V1\LessonPlanController::class, 'index'])->name('lesson-plans.index');
        Route::post('/lesson-plans', [V1\LessonPlanController::class, 'store'])->name('lesson-plans.store');
        Route::get('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'show'])->name('lesson-plans.show');
        Route::put('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'update'])->name('lesson-plans.update');
        Route::delete('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'destroy'])->name('lesson-plans.destroy');

        Route::get('/stock/low-stock', [V1\LowStockController::class, 'index'])->name('low-stock.index');
        Route::post('/stock/low-stock/items', [V1\LowStockController::class, 'storeItem'])->name('low-stock.items.store');
        Route::delete('/stock/low-stock/items/{item}', [V1\LowStockController::class, 'destroyItem'])->name('low-stock.items.destroy');
        Route::put('/stock/low-stock/message', [V1\LowStockController::class, 'updateMessage'])->name('low-stock.message');
        Route::post('/stock/low-stock/send', [V1\LowStockController::class, 'send'])->name('low-stock.send');
        Route::post('/stock/low-stock/history/{list}/resend', [V1\LowStockController::class, 'resend'])->name('low-stock.resend');
        Route::get('/stock/catalog', [V1\LowStockController::class, 'catalog'])->name('catalog.index');
        Route::post('/stock/catalog', [V1\LowStockController::class, 'storeCatalogItem'])->name('catalog.store');
        Route::put('/stock/catalog/{catalogItem}', [V1\LowStockController::class, 'updateCatalogItem'])->name('catalog.update');
        Route::delete('/stock/catalog/{catalogItem}', [V1\LowStockController::class, 'destroyCatalogItem'])->name('catalog.destroy');

        Route::get('/calendar', [V1\CalendarController::class, 'index'])->name('calendar.index');
        Route::post('/calendar', [V1\CalendarController::class, 'store'])->name('calendar.store');
        Route::get('/calendar/{event}', [V1\CalendarController::class, 'show'])->name('calendar.show');
        Route::put('/calendar/{event}', [V1\CalendarController::class, 'update'])->name('calendar.update');
        Route::patch('/calendar/{event}/complete', [V1\CalendarController::class, 'toggleComplete'])->name('calendar.complete');
        Route::delete('/calendar/{event}', [V1\CalendarController::class, 'destroy'])->name('calendar.destroy');

        Route::get('/compliance/{resource}', [V1\ComplianceController::class, 'index'])->name('compliance.index');
        Route::get('/compliance/{resource}/{id}', [V1\ComplianceController::class, 'show'])->whereNumber('id')->name('compliance.show');

        Route::middleware('api.role:nursery')->group(function () {
            Route::get('/finance/summary', [V1\FinanceController::class, 'summary'])->name('finance.summary');
            Route::get('/finance/payments', [V1\FinanceController::class, 'payments'])->name('finance.payments');
        });

        Route::get('/exports', [V1\ExportController::class, 'index'])->name('exports.index');
        Route::get('/exports/{key}/{id?}', [V1\ExportController::class, 'download'])->whereNumber('id')->name('exports.download');
    });

    Route::fallback(fn () => \App\Support\Api\ApiResponse::error('Endpoint not found.', 404));
});
