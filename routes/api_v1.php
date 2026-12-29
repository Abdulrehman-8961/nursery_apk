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
        Route::post('/register', [V1\AuthController::class, 'register'])->middleware(['bot.check:register', 'signup.limit'])->name('auth.register');
        Route::post('/forgot-password', [V1\AuthController::class, 'forgotPassword'])->middleware('bot.check:forgot')->name('auth.forgot-password');
        // Section 8: the two-step login code after the password.
        Route::post('/two-factor-challenge', [V1\AuthController::class, 'twoFactorChallenge'])->name('auth.two-factor-challenge');
    });

    // Token required, but usable before the email is verified / while a nursery is blocked.
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/auth/me', [V1\AuthController::class, 'me'])->name('auth.me');
        Route::post('/auth/logout', [V1\AuthController::class, 'logout'])->name('auth.logout');
        Route::post('/auth/logout-all', [V1\AuthController::class, 'logoutAll'])->name('auth.logout-all');
        Route::post('/auth/email/resend', [V1\AuthController::class, 'resendVerification'])
            ->middleware('throttle:6,1')
            ->name('auth.email.resend');
        Route::get('/auth/billing-link', [V1\AuthController::class, 'billingLink'])->name('auth.billing-link');
        // Section 8: two-step login settings (website Profile > Two-step login).
        Route::get('/auth/two-factor', [V1\AuthController::class, 'twoFactorStatus'])->name('auth.two-factor');
        Route::post('/auth/two-factor/enable', [V1\AuthController::class, 'twoFactorEnable'])->name('auth.two-factor.enable');
        Route::post('/auth/two-factor/confirm', [V1\AuthController::class, 'twoFactorConfirm'])->middleware('throttle:10,1')->name('auth.two-factor.confirm');
        Route::post('/auth/two-factor/recovery-codes', [V1\AuthController::class, 'twoFactorRecoveryCodes'])->name('auth.two-factor.recovery-codes');
        Route::delete('/auth/two-factor', [V1\AuthController::class, 'twoFactorDisable'])->name('auth.two-factor.disable');
        Route::post('/devices', [V1\DeviceController::class, 'store'])->name('devices.store');
        Route::delete('/devices', [V1\DeviceController::class, 'destroy'])->name('devices.destroy');
    });

    // Full access: verified nursery/staff account with an active nursery (web 'verified' + 'nursery.subscription').
    // Parent login (section 8): the family screens, for parent accounts only.
    Route::middleware(['auth:sanctum', 'api.role:parent'])->prefix('family')->name('family.')->controller(V1\FamilyController::class)->group(function () {
        Route::get('/children', 'children')->name('children');
        Route::get('/feed', 'feed')->name('feed');
        Route::get('/photos', 'photos')->name('photos');
        Route::get('/messages', 'messages')->name('messages');
        Route::post('/messages', 'sendMessage')->middleware('throttle:20,1')->name('messages.store');
        Route::get('/permissions', 'permissions')->name('permissions');
        Route::put('/permissions', 'savePermissions')->name('permissions.update');
        Route::get('/invoices', 'invoices')->name('invoices');
        Route::put('/account', 'updateAccount')->name('account.update');
        Route::post('/direct-debit', 'directDebit')->middleware('throttle:10,1')->name('direct-debit');
    });

    Route::middleware(['auth:sanctum', 'api.access'])->group(function () {
        Route::get('/profile', [V1\ProfileController::class, 'show'])->name('profile.show');
        Route::post('/auth/switch-staff/{target}', [V1\AuthController::class, 'switchStaff'])->middleware('throttle:api-auth')->name('auth.switch-staff');
        Route::put('/profile', [V1\ProfileController::class, 'update'])->name('profile.update');

        Route::get('/nursery', [V1\DashboardController::class, 'showNursery'])->name('nursery.show');

        // Parent login (section 8), nursery side: parent access per child and Parent messages.
        Route::get('/children/{child}/parents', [V1\ParentAccessController::class, 'show'])->name('children.parents.show');
        Route::post('/children/{child}/parents/invite', [V1\ParentAccessController::class, 'invite'])->middleware('throttle:20,1')->name('children.parents.invite');
        Route::delete('/children/{child}/parents/{parent}', [V1\ParentAccessController::class, 'remove'])->name('children.parents.remove');
        Route::get('/parent-messages', [V1\ParentAccessController::class, 'threads'])->name('parent-messages.index');
        Route::get('/parent-messages/{child}', [V1\ParentAccessController::class, 'conversation'])->name('parent-messages.show');
        Route::post('/parent-messages/{child}', [V1\ParentAccessController::class, 'reply'])->name('parent-messages.reply');

        // Section 8: staff rota and live ratios, and enquiries / waiting list / occupancy.
        Route::get('/staff/rota', [V1\StaffRotaController::class, 'index'])->name('staff.rota');
        Route::post('/staff/rota/shifts', [V1\StaffRotaController::class, 'store'])->name('staff.rota.shifts.store');
        Route::put('/staff/rota/shifts/{shift}', [V1\StaffRotaController::class, 'update'])->name('staff.rota.shifts.update');
        Route::delete('/staff/rota/shifts/{shift}', [V1\StaffRotaController::class, 'destroy'])->name('staff.rota.shifts.destroy');
        Route::post('/staff/rota/copy-week', [V1\StaffRotaController::class, 'copyWeek'])->name('staff.rota.copy-week');
        Route::get('/staff/ratios', [V1\StaffRotaController::class, 'ratios'])->name('staff.ratios');
        // New child registrations: the registration link and the children waiting for approval.
        Route::get('/child-registrations', [V1\ChildRegistrationController::class, 'index'])->name('child-registrations.index');
        Route::get('/child-registrations/{registration}', [V1\ChildRegistrationController::class, 'show'])->whereNumber('registration')->name('child-registrations.show');
        Route::post('/child-registrations/{registration}/approve', [V1\ChildRegistrationController::class, 'approve'])->whereNumber('registration')->name('child-registrations.approve');
        Route::delete('/child-registrations/{registration}', [V1\ChildRegistrationController::class, 'destroy'])->whereNumber('registration')->name('child-registrations.destroy');
        Route::get('/enquiries', [V1\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::post('/enquiries', [V1\EnquiryController::class, 'store'])->name('enquiries.store');
        Route::get('/enquiries/occupancy', [V1\EnquiryController::class, 'occupancy'])->name('enquiries.occupancy');
        Route::get('/enquiries/{enquiry}', [V1\EnquiryController::class, 'show'])->whereNumber('enquiry')->name('enquiries.show');
        Route::put('/enquiries/{enquiry}', [V1\EnquiryController::class, 'update'])->whereNumber('enquiry')->name('enquiries.update');
        Route::post('/enquiries/{enquiry}/enrol', [V1\EnquiryController::class, 'enrol'])->whereNumber('enquiry')->name('enquiries.enrol');
        Route::delete('/enquiries/{enquiry}', [V1\EnquiryController::class, 'destroy'])->whereNumber('enquiry')->name('enquiries.destroy');
        Route::get('/nursery/form', [V1\DashboardController::class, 'nurseryForm'])->name('nursery.form');
        Route::put('/nursery', [V1\DashboardController::class, 'saveNursery'])->name('nursery.update');
        Route::post('/home/logs/clear', [V1\DashboardController::class, 'clearLogs'])->name('home.logs.clear');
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
        Route::delete('/rooms/{room}', [V1\RoomController::class, 'destroy'])->name('rooms.destroy');
        // Section 6: the door kiosk (one room's children and who is in; Arrive / Leave use /logs/attendance).
        Route::get('/kiosk/rooms/{room}', [V1\KioskController::class, 'show'])->name('kiosk.show');

        Route::get('/children/form', [V1\ChildController::class, 'form'])->name('children.form');
        Route::get('/children/no-text-contacts', [V1\ChildController::class, 'noTextContacts'])->name('children.no-text-contacts');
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

        // "My Profile": a staff member's own staff file (before /staff/{staff}).
        Route::get('/staff/me', [V1\StaffController::class, 'me'])->name('staff.me');
        Route::put('/staff/me', [V1\StaffController::class, 'updateMe'])->name('staff.me.update');
        Route::get('/staff', [V1\StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/{staff}/documents', [V1\StaffController::class, 'documents'])->name('staff.documents');
        Route::post('/staff/{staff}/documents', [V1\StaffController::class, 'storeDocument'])->name('staff.documents.store');
        Route::delete('/staff-documents/{document}', [V1\StaffController::class, 'destroyDocument'])->name('staff.documents.destroy');
        Route::get('/staff-attendance', [V1\StaffAttendanceController::class, 'index'])->name('staff-attendance.index');
        Route::get('/staff-attendance/register', [V1\StaffAttendanceController::class, 'register'])->name('staff-attendance.register');
        Route::post('/staff-attendance', [V1\StaffAttendanceController::class, 'store'])->name('staff-attendance.store');
        Route::middleware('api.role:nursery')->group(function () {
            Route::post('/staff', [V1\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff-action-logs', [V1\StaffActionLogController::class, 'index'])->name('staff-action-logs.index');
            Route::get('/staff/invitations',[V1\StaffController::class, 'invitations'])->name('staff.invitations.index');
            Route::post('/staff/invitations', [V1\StaffController::class, 'invite'])->name('staff.invitations.store');
            Route::delete('/staff/invitations/{invitation}', [V1\StaffController::class, 'destroyInvitation'])->name('staff.invitations.destroy');
            Route::put('/staff/{staff}', [V1\StaffController::class, 'update'])->name('staff.update');
            Route::delete('/staff/{staff}', [V1\StaffController::class, 'destroy'])->name('staff.destroy');
        });
        Route::get('/staff/{staff}', [V1\StaffController::class, 'show'])->name('staff.show');

        Route::get('/schedule/daily', [V1\ScheduleController::class, 'daily'])->name('schedule.daily');
        Route::post('/schedule/daily/share', [V1\ScheduleController::class, 'share'])->name('schedule.share');

        Route::get('/photo-pdfs', [V1\PhotoPdfController::class, 'index'])->name('photo-pdfs.index');
        Route::post('/photo-pdfs/drafts', [V1\PhotoPdfController::class, 'storeDraft'])->name('photo-pdfs.drafts.store');
        Route::delete('/photo-pdfs/drafts/{draft}', [V1\PhotoPdfController::class, 'destroyDraft'])->name('photo-pdfs.drafts.destroy');
        Route::post('/photo-pdfs/generate', [V1\PhotoPdfController::class, 'generate'])->name('photo-pdfs.generate');
        Route::get('/photo-pdfs/history/{history}/download', [V1\PhotoPdfController::class, 'download'])->name('photo-pdfs.download');
        Route::delete('/photo-pdfs/history/{history}', [V1\PhotoPdfController::class, 'destroyHistory'])->name('photo-pdfs.history.destroy');
        Route::post('/schedule/daily/slots', [V1\ScheduleController::class, 'storeSlot'])->name('schedule.slots.store');
        Route::put('/schedule/daily/slots/{slot}', [V1\ScheduleController::class, 'updateSlot'])->name('schedule.slots.update');
        Route::delete('/schedule/daily/slots/{slot}', [V1\ScheduleController::class, 'destroySlot'])->name('schedule.slots.destroy');
        Route::get('/schedule/weekly', [V1\ScheduleController::class, 'weekly'])->name('schedule.weekly');
        Route::get('/schedule/weekly/categories', [V1\ScheduleController::class, 'categories'])->name('schedule.categories');
        Route::post('/schedule/weekly/categories', [V1\ScheduleController::class, 'saveCategory'])->name('schedule.categories.store');
        Route::put('/schedule/weekly/categories/{category}', [V1\ScheduleController::class, 'saveCategory'])->name('schedule.categories.update');
        Route::delete('/schedule/weekly/categories/{category}', [V1\ScheduleController::class, 'saveCategory'])->name('schedule.categories.destroy');
        Route::post('/schedule/weekly/categories/reorder', [V1\ScheduleController::class, 'reorderCategories'])->name('schedule.categories.reorder');
        Route::post('/schedule/weekly/{plan}/share', [V1\ScheduleController::class, 'shareWeekly'])->name('schedule.weekly.share');
        Route::put('/schedule/weekly', [V1\ScheduleController::class, 'saveWeekly'])->name('schedule.weekly.save');

        Route::get('/risk-assessment', [V1\RiskAssessmentController::class, 'index'])->name('risk-assessment.index');
        Route::get('/risk-assessment/pdf', [V1\RiskAssessmentController::class, 'sheetPdf'])->name('risk-assessment.pdf');
        Route::post('/risk-assessment/{type}', [V1\RiskAssessmentController::class, 'check'])->whereIn('type', ['weekly', 'daily'])->name('risk-assessment.check');

        Route::get('/lesson-plans', [V1\LessonPlanController::class, 'index'])->name('lesson-plans.index');
        Route::post('/lesson-plans/reorder', [V1\LessonPlanController::class, 'reorder'])->name('lesson-plans.reorder');
        Route::post('/lesson-plans/{lessonPlan}/courses', [V1\LessonPlanController::class, 'course'])->name('lesson-plans.courses.store');
        Route::put('/lesson-plans/{lessonPlan}/courses/{course}', [V1\LessonPlanController::class, 'course'])->name('lesson-plans.courses.update');
        Route::delete('/lesson-plans/{lessonPlan}/courses/{course}', [V1\LessonPlanController::class, 'course'])->name('lesson-plans.courses.destroy');
        Route::post('/lesson-plans/{lessonPlan}/courses/reorder', [V1\LessonPlanController::class, 'reorderCourses'])->name('lesson-plans.courses.reorder');
        Route::get('/lesson-plans/{lessonPlan}/attachments/{index}', [V1\LessonPlanController::class, 'attachment'])->whereNumber('index')->name('lesson-plans.attachments');
        Route::post('/lesson-plans', [V1\LessonPlanController::class, 'store'])->name('lesson-plans.store');
        Route::get('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'show'])->name('lesson-plans.show');
        Route::put('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'update'])->name('lesson-plans.update');
        Route::delete('/lesson-plans/{lessonPlan}', [V1\LessonPlanController::class, 'destroy'])->name('lesson-plans.destroy');

        Route::get('/stock/low-stock', [V1\LowStockController::class, 'index'])->name('low-stock.index');
        Route::post('/stock/low-stock/items', [V1\LowStockController::class, 'storeItem'])->name('low-stock.items.store');
        Route::post('/stock/low-stock/items/reorder', [V1\LowStockController::class, 'reorder'])->name('low-stock.items.reorder');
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

        Route::get('/meal-menu', [V1\MealMenuController::class, 'show'])->name('meal-menu.show');
        Route::get('/meal-menu/pdf', [V1\MealMenuController::class, 'pdf'])->name('meal-menu.pdf');
        Route::put('/meal-menu', [V1\MealMenuController::class, 'save'])->name('meal-menu.save');
        Route::delete('/meal-menu/{menu}', [V1\MealMenuController::class, 'destroy'])->name('meal-menu.destroy');
        Route::get('/meal-menu/templates', [V1\MealMenuController::class, 'templates'])->name('meal-menu.templates.index');
        Route::post('/meal-menu/templates', [V1\MealMenuController::class, 'storeTemplate'])->name('meal-menu.templates.store');
        Route::put('/meal-menu/templates/{template}', [V1\MealMenuController::class, 'updateTemplate'])->name('meal-menu.templates.update');
        Route::delete('/meal-menu/templates/{template}', [V1\MealMenuController::class, 'destroyTemplate'])->name('meal-menu.templates.destroy');
        Route::post('/meal-menu/templates/{template}/apply', [V1\MealMenuController::class, 'applyTemplate'])->name('meal-menu.templates.apply');
        Route::get('/meal-menu/templates/{template}/pdf', [V1\MealMenuController::class, 'templatePdf'])->name('meal-menu.templates.pdf');
        Route::get('/children/{child}/menu-plans', [V1\MealMenuController::class, 'childPlans'])->name('children.menu-plans.index');
        Route::post('/children/{child}/menu-plans', [V1\MealMenuController::class, 'storeChildPlan'])->name('children.menu-plans.store');
        Route::put('/menu-plans/{menuPlan}', [V1\MealMenuController::class, 'updateChildPlan'])->name('menu-plans.update');
        Route::delete('/menu-plans/{menuPlan}', [V1\MealMenuController::class, 'destroyChildPlan'])->name('menu-plans.destroy');

        Route::get('/web-pages/{page}', [V1\WebPageController::class, 'show'])->name('web-pages.show');
        Route::get('/search', [V1\SearchController::class, 'index'])->name('search');
        Route::post('/child-absences', [V1\ChildAbsenceController::class, 'store'])->name('child-absences.store');

        Route::get('/settings/home-actions', [V1\SettingsController::class, 'homeActions'])->name('settings.home-actions');
        Route::put('/settings/home-actions', [V1\SettingsController::class, 'saveHomeActions'])->name('settings.home-actions.save');
        Route::get('/settings/labels', [V1\SettingsController::class, 'labels'])->name('settings.labels');
        Route::put('/settings/labels', [V1\SettingsController::class, 'saveLabels'])->name('settings.labels.save');
        Route::get('/settings/print-pack', [V1\SettingsController::class, 'printPack'])->name('settings.print-pack');
        Route::get('/settings/print-pack/pdf', [V1\SettingsController::class, 'printPackPdf'])->name('settings.print-pack.pdf');
        Route::get('/settings/billing', [V1\SettingsController::class, 'billing'])->middleware('api.role:nursery')->name('settings.billing');
        Route::post('/settings/billing/cancel-trial', [V1\SettingsController::class, 'cancelTrial'])->middleware('api.role:nursery')->name('settings.billing.cancel-trial');

        Route::get('/staff-records/{section}', [V1\StaffRecordsController::class, 'section'])->name('staff-records.section');
        // The owner, or a staff member on their own agreement (checked by the website controller).
        Route::get('/staff/{staff}/contract', [V1\StaffRecordsController::class, 'contract'])->name('staff.contract');
        Route::put('/staff/{staff}/contract', [V1\StaffRecordsController::class, 'updateContract'])->name('staff.contract.update');
        Route::middleware('api.role:nursery')->group(function () {
            Route::get('/staff/{staff}/references', [V1\StaffRecordsController::class, 'references'])->name('staff.references');
            Route::put('/staff/{staff}/references/{number}', [V1\StaffRecordsController::class, 'updateReference'])->whereNumber('number')->name('staff.references.update');
        });

        Route::get('/tracking/reviews/form', [V1\TrackingController::class, 'form'])->name('tracking.reviews.form');
        Route::get('/tracking/reviews', [V1\TrackingController::class, 'reviews'])->name('tracking.reviews.index');
        Route::post('/tracking/reviews', [V1\TrackingController::class, 'store'])->name('tracking.reviews.store');
        Route::get('/tracking/reviews/{review}', [V1\TrackingController::class, 'show'])->name('tracking.reviews.show');
        Route::put('/tracking/reviews/{review}', [V1\TrackingController::class, 'update'])->name('tracking.reviews.update');
        Route::delete('/tracking/reviews/{review}', [V1\TrackingController::class, 'destroy'])->name('tracking.reviews.destroy');
        Route::get('/tracking/{page}', [V1\TrackingController::class, 'page'])->name('tracking.page');

        Route::get('/compliance/{resource}/form', [V1\ComplianceController::class, 'form'])->name('compliance.form');
        Route::post('/compliance/policies/{id}/review', [V1\ComplianceController::class, 'reviewPolicy'])->whereNumber('id')->name('compliance.policies.review');
        Route::get('/compliance/policies/{id}/history', [V1\ComplianceController::class, 'policyHistory'])->whereNumber('id')->name('compliance.policies.history');
        Route::post('/compliance/{resource}', [V1\ComplianceController::class, 'store'])->name('compliance.store');
        Route::put('/compliance/{resource}/{id?}', [V1\ComplianceController::class, 'update'])->whereNumber('id')->name('compliance.update');
        Route::delete('/compliance/{resource}/{id}', [V1\ComplianceController::class, 'destroy'])->whereNumber('id')->name('compliance.destroy');
        Route::get('/compliance/{resource}', [V1\ComplianceController::class, 'index'])->name('compliance.index');
        Route::get('/compliance/{resource}/{id}', [V1\ComplianceController::class, 'show'])->whereNumber('id')->name('compliance.show');

        Route::middleware('api.role:nursery')->group(function () {
            Route::get('/finance/summary', [V1\FinanceController::class, 'summary'])->name('finance.summary');
            Route::get('/finance/payments', [V1\FinanceController::class, 'payments'])->name('finance.payments');
            Route::get('/finance/invoices/{payment}', [V1\FinanceController::class, 'invoice'])->name('finance.invoice');
            Route::get('/finance/invoices/{payment}/pdf', [V1\FinanceController::class, 'invoicePdf'])->name('finance.invoice.pdf');

            // Parent Fees (section 8), the same as the website's Parent Fees pages.
            Route::prefix('/parent-fees')->name('parent-fees.')->controller(V1\ParentInvoiceController::class)->group(function () {
                Route::get('/invoices', 'index')->name('index');
                Route::post('/invoices/generate', 'generate')->name('generate');
                Route::post('/invoices', 'store')->name('store');
                Route::get('/invoices/{invoice}', 'show')->name('show');
                Route::put('/invoices/{invoice}', 'update')->name('update');
                Route::delete('/invoices/{invoice}', 'destroy')->name('destroy');
                Route::post('/invoices/{invoice}/lines', 'addLine')->name('lines.store');
                Route::delete('/invoices/{invoice}/lines/{line}', 'deleteLine')->name('lines.destroy');
                Route::post('/invoices/{invoice}/send', 'send')->name('send');
                Route::post('/invoices/{invoice}/remind', 'remind')->name('remind');
                Route::post('/invoices/{invoice}/void', 'void')->name('void');
                Route::post('/invoices/{invoice}/payments', 'recordPayment')->name('payments.store');
                Route::delete('/invoices/{invoice}/payments/{payment}', 'deletePayment')->name('payments.destroy');
                Route::post('/invoices/{invoice}/sync', 'sync')->name('sync');
                Route::post('/invoices/{invoice}/direct-debit/collect', 'collectDirectDebit')->name('direct-debit.collect');
                Route::post('/invoices/{invoice}/direct-debit/sync', 'syncDirectDebit')->name('direct-debit.sync');
                Route::get('/settings', 'settings')->name('settings');
                Route::put('/settings', 'saveSettings')->name('settings.update');
            });
        });

        Route::get('/exports', [V1\ExportController::class, 'index'])->name('exports.index');
        Route::get('/reports/attendance-sheet', [V1\ReportController::class, 'attendanceSheet'])->name('reports.attendance-sheet');
        Route::get('/reports/attendance-sheet/pdf', [V1\ReportController::class, 'attendanceSheetPdf'])->name('reports.attendance-sheet.pdf');
        Route::get('/reports/dashboard', [V1\ReportController::class, 'dashboard'])->name('reports.dashboard');
        Route::get('/reports/{report}', [V1\ReportController::class, 'show'])->name('reports.show');
        Route::get('/exports/{key}/{id?}', [V1\ExportController::class, 'download'])->whereNumber('id')->name('exports.download');
    });

    Route::fallback(fn () => \App\Support\Api\ApiResponse::error('Endpoint not found.', 404));
});
