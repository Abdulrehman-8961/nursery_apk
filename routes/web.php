<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

Route::get('/', function () {
    return view('welcome');
});

Route::get('/privacy', function () {
    return view('privacy');
});

Route::get('/terms', function () {
    return view('terms');
});

Auth::routes(['verify' => true]);

Route::post('/impersonation/stop', [App\Http\Controllers\ImpersonationController::class, 'stop'])
    ->name('impersonation.stop')
    ->middleware('auth');

Route::get('/nursery-disabled', function () {
    $user = auth()->user();
    if (!$user) {
        return redirect()->route('login');
    }

    return view('nursery_disabled');
})->name('nursery.disabled')->middleware(['auth', 'verified']);

Route::get('/payment-links/{paymentLink:token}', [App\Http\Controllers\PaymentLinkController::class, 'show'])->name('payment_links.show');
Route::get('/parent/children/{token}', [App\Http\Controllers\ParentChildProfileController::class, 'show'])->name('parent.children.edit');
Route::put('/parent/children/{token}', [App\Http\Controllers\ParentChildProfileController::class, 'submit'])->name('parent.children.update');

Route::prefix('super-admin')
    ->name('super_admin.')
    ->middleware(['auth', 'verified', 'superadmin'])
    ->group(function () {
        Route::get('/', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'index'])->name('index');
        Route::get('/link', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'link'])->name('link.index');
        Route::post('/link', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'linkStore'])->name('link.store');
        Route::put('/link/{paymentLink}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'linkUpdate'])->name('link.update');
        Route::delete('/link/{paymentLink}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'linkDestroy'])->name('link.destroy');
        Route::get('/users', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'users'])->name('users.index');
        Route::get('/users/data', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'usersData'])->name('users.data');
        Route::delete('/users/{user}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'userDestroy'])->name('users.destroy');
        Route::get('/users/{user}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'userShow'])->name('users.show');
        Route::post('/users/{user}/impersonate', [App\Http\Controllers\ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::get('/nurseries/data', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'nurseriesData'])->name('nurseries.data');
        Route::get('/nurseries/{nursery}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'nurseryShow'])->name('nurseries.show');
        Route::post('/nurseries/{nursery}/disable', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'nurseryDisableUpdate'])->name('nurseries.disable.update');
        Route::post('/nurseries/{nursery}/billing', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'nurseryBillingUpdate'])->name('nurseries.billing.update');
        Route::get('/transactions', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'transactions'])->name('transactions.index');
        Route::get('/transactions/data', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'transactionsData'])->name('transactions.data');
        Route::get('/transactions/{payment}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'transactionShow'])->name('transactions.show');
    });

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/nursery/create', [App\Http\Controllers\NurseryController::class, 'create'])->name('nurseries.create');
    Route::post('/nursery', [App\Http\Controllers\NurseryController::class, 'store'])->name('nurseries.store');
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/billing', [App\Http\Controllers\BillingController::class, 'show'])->name('billing.subscribe');
    Route::get('/billing/history', [App\Http\Controllers\BillingController::class, 'history'])->name('billing.history');
    Route::get('/billing/invoices/{payment}', [App\Http\Controllers\BillingController::class, 'invoice'])->name('billing.invoice');
    Route::post('/billing/checkout', [App\Http\Controllers\BillingController::class, 'checkout'])->name('billing.checkout');
    Route::post('/billing/confirm', [App\Http\Controllers\BillingController::class, 'confirm'])->name('billing.confirm');
    Route::get('/sms-demo', [App\Http\Controllers\SmsController::class, 'index'])->name('sms-demo.index');
    Route::post('/sms-demo', [App\Http\Controllers\SmsController::class, 'store'])->name('sms-demo.store');
});

Route::middleware(['auth', 'verified', 'nursery.subscription'])->group(function () {
    Route::get('/calendar', [App\Http\Controllers\CalendarController::class, 'index'])->name('calendar.index');
    Route::post('/calendar', [App\Http\Controllers\CalendarController::class, 'store'])->name('calendar.store');
    Route::get('/calendar/{event}/edit', [App\Http\Controllers\CalendarController::class, 'edit'])->name('calendar.edit');
    Route::put('/calendar/{event}', [App\Http\Controllers\CalendarController::class, 'update'])->name('calendar.update');
    Route::patch('/calendar/{event}/complete', [App\Http\Controllers\CalendarController::class, 'toggleComplete'])->name('calendar.toggle-complete');
    Route::delete('/calendar/{event}', [App\Http\Controllers\CalendarController::class, 'destroy'])->name('calendar.destroy');
    Route::get('/rooms/create', [App\Http\Controllers\RoomController::class, 'create'])->name('rooms.create');
    Route::post('/rooms', [App\Http\Controllers\RoomController::class, 'store'])->name('rooms.store');
    Route::get('/rooms/{room}/edit', [App\Http\Controllers\RoomController::class, 'edit'])->name('rooms.edit');
    Route::put('/rooms/{room}', [App\Http\Controllers\RoomController::class, 'update'])->name('rooms.update');
    Route::get('/staff', [App\Http\Controllers\StaffController::class, 'index'])->name('staff.index');
    Route::get('/staff/create', [App\Http\Controllers\StaffController::class, 'create'])->name('staff.create');
    Route::post('/staff', [App\Http\Controllers\StaffController::class, 'store'])->name('staff.store');
    Route::get('/staff/{staff}/profile.pdf', [App\Http\Controllers\StaffController::class, 'downloadProfile'])->name('staff.profile.download');
    Route::get('/staff/{staff}/documents', [App\Http\Controllers\StaffDocumentController::class, 'index'])->name('staff.documents.index');
    Route::post('/staff/{staff}/documents', [App\Http\Controllers\StaffDocumentController::class, 'store'])->name('staff.documents.store');
    Route::get('/staff/{staff}/contract', [App\Http\Controllers\StaffEmploymentController::class, 'contract'])->name('staff.contract');
    Route::put('/staff/{staff}/contract', [App\Http\Controllers\StaffEmploymentController::class, 'updateContract'])->name('staff.contract.update');
    Route::get('/staff/{staff}/contract/download', [App\Http\Controllers\StaffEmploymentController::class, 'downloadContract'])->name('staff.contract.download');
    Route::get('/staff/{staff}/references', [App\Http\Controllers\StaffEmploymentController::class, 'references'])->name('staff.references');
    Route::put('/staff/{staff}/references/{number}', [App\Http\Controllers\StaffEmploymentController::class, 'updateReference'])->whereNumber('number')->name('staff.references.update');
    Route::get('/staff/{staff}/references/download', [App\Http\Controllers\StaffEmploymentController::class, 'downloadReferences'])->name('staff.references.download');
    Route::get('/staff/documents/{document}/open', [App\Http\Controllers\StaffDocumentController::class, 'open'])->name('staff.documents.open');
    Route::get('/staff/documents/{document}/download', [App\Http\Controllers\StaffDocumentController::class, 'download'])->name('staff.documents.download');
    Route::delete('/staff/documents/{document}', [App\Http\Controllers\StaffDocumentController::class, 'destroy'])->name('staff.documents.destroy');
    Route::get('/staff/{staff}/edit', [App\Http\Controllers\StaffController::class, 'edit'])->name('staff.edit');
    Route::put('/staff/{staff}', [App\Http\Controllers\StaffController::class, 'update'])->name('staff.update');
    Route::delete('/staff/{staff}', [App\Http\Controllers\StaffController::class, 'destroy'])->name('staff.delete');
    Route::delete('/staff/invitations/{invitation}', [App\Http\Controllers\StaffController::class, 'destroyInvitation'])->name('staff.invitation.delete');
    Route::post('/staff/invite', [App\Http\Controllers\StaffController::class, 'invite'])->name('staff.invite');
    Route::get('/staff/overview', [App\Http\Controllers\SectionOverviewController::class, 'staff'])->name('staff.overview');
    Route::get('/staff-records', [App\Http\Controllers\StaffRecordsController::class, 'index'])->name('staff.records');
    Route::get('/staff-records/sign-in-out', [App\Http\Controllers\StaffRecordsController::class, 'signInOut'])->name('staff.records.sign-in-out');
    Route::get('/staff-records/attendance/{staff}', [App\Http\Controllers\StaffRecordsController::class, 'attendanceHistory'])->name('staff.records.attendance-history');
    Route::get('/staff-records/dbs-records', [App\Http\Controllers\StaffRecordsController::class, 'dbsRecords'])->name('staff.records.dbs');
    Route::get('/staff-records/training-certificates', [App\Http\Controllers\StaffRecordsController::class, 'trainingCertificates'])->name('staff.records.training');
    Route::get('/staff-records/references', [App\Http\Controllers\StaffRecordsController::class, 'references'])->name('staff.records.references');
    Route::get('/staff-records/contracts', [App\Http\Controllers\StaffRecordsController::class, 'contracts'])->name('staff.records.contracts');
    Route::get('/staff-records/key-children', [App\Http\Controllers\StaffRecordsController::class, 'keyChildren'])->name('staff.records.key-children');
    Route::get('/staff-records/key-children/print', [App\Http\Controllers\StaffRecordsController::class, 'keyChildrenPrint'])->name('staff.records.key-children.print');
    Route::post('/staff-records/attendance', [App\Http\Controllers\StaffRecordsController::class, 'storeAttendance'])->name('staff.attendance.store');
    Route::get('/children', [App\Http\Controllers\ChildController::class, 'index'])->name('children.index');
    Route::get('/children/overview', [App\Http\Controllers\SectionOverviewController::class, 'children'])->name('children.overview');
    Route::get('/children/records', [App\Http\Controllers\ChildRecordsController::class, 'index'])->name('children.records');
    Route::get('/children/records/all-about-me', [App\Http\Controllers\ChildRecordsController::class, 'allAboutMe'])->name('children.records.all-about-me');
    Route::get('/children/records/contracts', [App\Http\Controllers\ChildRecordsController::class, 'contracts'])->name('children.records.contracts');
    Route::get('/children/records/consent-permissions', [App\Http\Controllers\ChildRecordsController::class, 'consentPermissions'])->name('children.records.consent-permissions');
    Route::get('/children/records/medical', [App\Http\Controllers\ChildRecordsController::class, 'medical'])->name('children.records.medical');
    Route::get('/children/records/documents', [App\Http\Controllers\ChildRecordsController::class, 'documents'])->name('children.records.documents');
    Route::get('/children/records/required-id', [App\Http\Controllers\ChildRecordsController::class, 'requiredId'])->name('children.records.required-id');
    Route::get('/children/records/funding-codes', [App\Http\Controllers\ChildRecordsController::class, 'fundingCodes'])->name('children.records.funding-codes');
    Route::get('/children/learning-journey', [App\Http\Controllers\ChildRecordsController::class, 'learningJourney'])->name('children.learning-journey');
    Route::get('/children/export.csv', [App\Http\Controllers\ChildController::class, 'exportCsv'])->name('children.export.csv');
    Route::get('/children/export.pdf', [App\Http\Controllers\ChildController::class, 'exportPdf'])->name('children.export.pdf');
    Route::get('/children/create', [App\Http\Controllers\ChildController::class, 'create'])->name('children.create');
    Route::post('/children', [App\Http\Controllers\ChildController::class, 'store'])->name('children.store');
    Route::get('/children/{child}/menu-plans', [App\Http\Controllers\ChildMenuPlanController::class, 'index'])->name('children.menu-plans.index');
    Route::post('/children/{child}/menu-plans', [App\Http\Controllers\ChildMenuPlanController::class, 'store'])->name('children.menu-plans.store');
    Route::get('/children/menu-plans/{menuPlan}/edit', [App\Http\Controllers\ChildMenuPlanController::class, 'edit'])->name('children.menu-plans.edit');
    Route::put('/children/menu-plans/{menuPlan}', [App\Http\Controllers\ChildMenuPlanController::class, 'update'])->name('children.menu-plans.update');
    Route::delete('/children/menu-plans/{menuPlan}', [App\Http\Controllers\ChildMenuPlanController::class, 'destroy'])->name('children.menu-plans.destroy');
    Route::get('/children/menu-plans/{menuPlan}/download', [App\Http\Controllers\ChildMenuPlanController::class, 'download'])->name('children.menu-plans.download');
    Route::get('/children/{child}/edit', [App\Http\Controllers\ChildController::class, 'edit'])->name('children.edit');
    Route::get('/children/{child}/profile.pdf', [App\Http\Controllers\ChildController::class, 'downloadProfile'])->name('children.profile.download');
    Route::get('/children/{child}/logs/today/download', [App\Http\Controllers\ChildController::class, 'downloadTodayLogs'])->name('children.logs.today.download');
    Route::get('/children/required-files/{file}/download', [App\Http\Controllers\ChildController::class, 'downloadRequiredFile'])->name('children.required-files.download');
    Route::put('/children/{child}', [App\Http\Controllers\ChildController::class, 'update'])->name('children.update');
    Route::delete('/children/{child}', [App\Http\Controllers\ChildController::class, 'destroy'])->name('children.destroy');
    Route::get('/curriculum', [App\Http\Controllers\SectionOverviewController::class, 'curriculum'])->name('curriculum.index');
    Route::get('/curriculum/areas', [App\Http\Controllers\CurriculumController::class, 'areas'])->name('curriculum.areas');
    Route::get('/curriculum/folders', [App\Http\Controllers\CurriculumController::class, 'folders'])->name('curriculum.folders');
    Route::get('/tracking', [App\Http\Controllers\SectionOverviewController::class, 'tracking'])->name('tracking.index');
    Route::get('/tracking/termly-tracking', [App\Http\Controllers\TrackingController::class, 'termlyTracking'])->name('tracking.termly-tracking');
    Route::get('/tracking/termly-reminders', [App\Http\Controllers\TrackingController::class, 'termlyReminders'])->name('tracking.termly-reminders');
    Route::get('/tracking/27-month-check', [App\Http\Controllers\TrackingController::class, 'twentySevenMonthCheck'])->name('tracking.27-month-check');
    Route::get('/tracking/learning-evidence', [App\Http\Controllers\TrackingController::class, 'learningEvidence'])->name('tracking.learning-evidence');
    Route::get('/tracking/reviews/create', [App\Http\Controllers\ChildProgressReviewController::class, 'create'])->name('tracking.reviews.create');
    Route::get('/tracking/reviews/history', [App\Http\Controllers\ChildProgressReviewController::class, 'history'])->name('tracking.reviews.history');
    Route::post('/tracking/reviews', [App\Http\Controllers\ChildProgressReviewController::class, 'store'])->name('tracking.reviews.store');
    Route::get('/tracking/reviews/{review}/edit', [App\Http\Controllers\ChildProgressReviewController::class, 'edit'])->name('tracking.reviews.edit');
    Route::put('/tracking/reviews/{review}', [App\Http\Controllers\ChildProgressReviewController::class, 'update'])->name('tracking.reviews.update');
    Route::delete('/tracking/reviews/{review}', [App\Http\Controllers\ChildProgressReviewController::class, 'destroy'])->name('tracking.reviews.destroy');
    Route::get('/tracking/reviews/{review}/download', [App\Http\Controllers\ChildProgressReviewController::class, 'download'])->name('tracking.reviews.download');
    Route::get('/compliance', [App\Http\Controllers\SectionOverviewController::class, 'compliance'])->name('compliance.index');
    Route::get('/compliance/policies', [App\Http\Controllers\CompliancePolicyController::class, 'index'])->name('compliance.policies.index');
    Route::get('/compliance/policies/{policy}', [App\Http\Controllers\CompliancePolicyController::class, 'show'])->name('compliance.policies.show');
    Route::get('/compliance/policies/{policy}/edit', [App\Http\Controllers\CompliancePolicyController::class, 'edit'])->name('compliance.policies.edit');
    Route::put('/compliance/policies/{policy}', [App\Http\Controllers\CompliancePolicyController::class, 'update'])->name('compliance.policies.update');
    Route::post('/compliance/policies/{policy}/review', [App\Http\Controllers\CompliancePolicyController::class, 'review'])->name('compliance.policies.review');
    Route::get('/compliance/policies/{policy}/history', [App\Http\Controllers\CompliancePolicyController::class, 'history'])->name('compliance.policies.history');
    Route::get('/compliance/policies/{policy}/download', [App\Http\Controllers\CompliancePolicyController::class, 'download'])->name('compliance.policies.download');
    Route::get('/compliance/risk-assessments', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'index'])->name('compliance.risk-assessments.index');
    Route::get('/compliance/risk-assessments/create', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'create'])->name('compliance.risk-assessments.create');
    Route::post('/compliance/risk-assessments', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'store'])->name('compliance.risk-assessments.store');
    Route::get('/compliance/risk-assessments/{assessment}/edit', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'edit'])->name('compliance.risk-assessments.edit');
    Route::put('/compliance/risk-assessments/{assessment}', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'update'])->name('compliance.risk-assessments.update');
    Route::get('/compliance/risk-assessments/{assessment}/download', [App\Http\Controllers\ComplianceRiskAssessmentController::class, 'download'])->name('compliance.risk-assessments.download');
    Route::get('/compliance/incidents', [App\Http\Controllers\ComplianceIncidentFormController::class, 'index'])->name('compliance.incidents.index');
    Route::get('/compliance/incidents/create', [App\Http\Controllers\ComplianceIncidentFormController::class, 'create'])->name('compliance.incidents.create');
    Route::post('/compliance/incidents', [App\Http\Controllers\ComplianceIncidentFormController::class, 'store'])->name('compliance.incidents.store');
    Route::get('/compliance/incidents/{incident}/edit', [App\Http\Controllers\ComplianceIncidentFormController::class, 'edit'])->name('compliance.incidents.edit');
    Route::put('/compliance/incidents/{incident}', [App\Http\Controllers\ComplianceIncidentFormController::class, 'update'])->name('compliance.incidents.update');
    Route::get('/compliance/incidents/{incident}/download', [App\Http\Controllers\ComplianceIncidentFormController::class, 'download'])->name('compliance.incidents.download');
    Route::get('/ofsted-ready', [App\Http\Controllers\OfstedReadyController::class, 'index'])->name('ofsted-ready.index');
    Route::get('/ofsted-ready/policies', [App\Http\Controllers\CompliancePolicyController::class, 'index'])->name('ofsted-ready.policies');
    Route::get('/ofsted-ready/fire-drills', [App\Http\Controllers\OfstedReadyController::class, 'fireDrills'])->name('ofsted-ready.fire-drills');
    Route::get('/ofsted-ready/fire-plan', [App\Http\Controllers\OfstedReadyController::class, 'firePlan'])->name('ofsted-ready.fire-plan');
    Route::get('/compliance/fire-safety/drills', [App\Http\Controllers\FireSafetyController::class, 'drills'])->name('fire-safety.drills.index');
    Route::get('/compliance/fire-safety/drills/create', [App\Http\Controllers\FireSafetyController::class, 'createDrill'])->name('fire-safety.drills.create');
    Route::post('/compliance/fire-safety/drills', [App\Http\Controllers\FireSafetyController::class, 'storeDrill'])->name('fire-safety.drills.store');
    Route::get('/compliance/fire-safety/drills/print', [App\Http\Controllers\FireSafetyController::class, 'downloadDrills'])->name('fire-safety.drills.download');
    Route::get('/compliance/fire-safety/drills/{drill}/print', [App\Http\Controllers\FireSafetyController::class, 'downloadDrill'])->name('fire-safety.drills.download-one');
    Route::get('/compliance/fire-safety/drills/{drill}/edit', [App\Http\Controllers\FireSafetyController::class, 'editDrill'])->name('fire-safety.drills.edit');
    Route::get('/compliance/fire-safety/drills/{drill}', [App\Http\Controllers\FireSafetyController::class, 'showDrill'])->name('fire-safety.drills.show');
    Route::put('/compliance/fire-safety/drills/{drill}', [App\Http\Controllers\FireSafetyController::class, 'updateDrill'])->name('fire-safety.drills.update');
    Route::delete('/compliance/fire-safety/drills/{drill}', [App\Http\Controllers\FireSafetyController::class, 'destroyDrill'])->name('fire-safety.drills.destroy');
    Route::get('/compliance/fire-safety/plan', [App\Http\Controllers\FireSafetyController::class, 'plan'])->name('fire-safety.plan');
    Route::put('/compliance/fire-safety/plan', [App\Http\Controllers\FireSafetyController::class, 'updatePlan'])->name('fire-safety.plan.update');
    Route::get('/compliance/fire-safety/plan/print', [App\Http\Controllers\FireSafetyController::class, 'downloadPlan'])->name('fire-safety.plan.download');
    Route::get('/compliance/fire-safety/evacuation-map', [App\Http\Controllers\FireEvacuationMapController::class, 'index'])->name('fire-safety.maps.index');
    Route::post('/compliance/fire-safety/evacuation-map', [App\Http\Controllers\FireEvacuationMapController::class, 'store'])->name('fire-safety.maps.store');
    Route::get('/compliance/fire-safety/evacuation-map/history', [App\Http\Controllers\FireEvacuationMapController::class, 'history'])->name('fire-safety.maps.history');
    Route::get('/compliance/fire-safety/evacuation-map/{map}/file', [App\Http\Controllers\FireEvacuationMapController::class, 'viewFile'])->name('fire-safety.maps.file');
    Route::get('/compliance/fire-safety/evacuation-map/{map}/download', [App\Http\Controllers\FireEvacuationMapController::class, 'downloadFile'])->name('fire-safety.maps.download');
    Route::get('/compliance/fire-safety/evacuation-map/{map}/print', [App\Http\Controllers\FireEvacuationMapController::class, 'downloadPdf'])->name('fire-safety.maps.print');
    Route::get('/compliance/fire-safety/evacuation-map/{map}', [App\Http\Controllers\FireEvacuationMapController::class, 'show'])->name('fire-safety.maps.show');
    Route::put('/compliance/fire-safety/evacuation-map/{map}', [App\Http\Controllers\FireEvacuationMapController::class, 'update'])->name('fire-safety.maps.update');
    Route::get('/compliance/fire-safety/risk-assessments', [App\Http\Controllers\FireRiskAssessmentController::class, 'index'])->name('fire-safety.risk-assessments.index');
    Route::get('/compliance/fire-safety/risk-assessments/create', [App\Http\Controllers\FireRiskAssessmentController::class, 'create'])->name('fire-safety.risk-assessments.create');
    Route::post('/compliance/fire-safety/risk-assessments', [App\Http\Controllers\FireRiskAssessmentController::class, 'store'])->name('fire-safety.risk-assessments.store');
    Route::get('/compliance/fire-safety/risk-assessments/{assessment}/edit', [App\Http\Controllers\FireRiskAssessmentController::class, 'edit'])->name('fire-safety.risk-assessments.edit');
    Route::put('/compliance/fire-safety/risk-assessments/{assessment}', [App\Http\Controllers\FireRiskAssessmentController::class, 'update'])->name('fire-safety.risk-assessments.update');
    Route::get('/compliance/fire-safety/risk-assessments/{assessment}/download', [App\Http\Controllers\FireRiskAssessmentController::class, 'download'])->name('fire-safety.risk-assessments.download');
    Route::get('/compliance/fire-safety/risk-assessments/{assessment}', [App\Http\Controllers\FireRiskAssessmentController::class, 'show'])->name('fire-safety.risk-assessments.show');
    Route::get('/ofsted-ready/inspection-readiness-dashboard', [App\Http\Controllers\OfstedReadyController::class, 'inspectionDashboard'])->name('ofsted-ready.inspection-dashboard');
    Route::get('/ofsted-ready/missing-documents', [App\Http\Controllers\OfstedReadyController::class, 'missingDocuments'])->name('ofsted-ready.missing-documents');
    Route::get('/ofsted-ready/expiring-certificates', [App\Http\Controllers\OfstedReadyController::class, 'expiringCertificates'])->name('ofsted-ready.expiring-certificates');
    Route::get('/ofsted-ready/evidence-folder', [App\Http\Controllers\OfstedReadyController::class, 'evidenceFolder'])->name('ofsted-ready.evidence-folder');
    Route::get('/ofsted-ready/parent-feedback', [App\Http\Controllers\OfstedReadyController::class, 'parentFeedback'])->name('ofsted-ready.parent-feedback');
    Route::get('/ofsted-ready/policy-review-dates', [App\Http\Controllers\OfstedReadyController::class, 'policyReviewDates'])->name('ofsted-ready.policy-review-dates');
    Route::get('/ofsted-ready/action-list', [App\Http\Controllers\OfstedReadyController::class, 'actionList'])->name('ofsted-ready.action-list');
    Route::get('/ofsted-ready/checklist', [App\Http\Controllers\OfstedReadyController::class, 'checklist'])->name('ofsted-ready.checklist');
    Route::get('/ofsted-ready/safer-sleep-checklist', [App\Http\Controllers\OfstedReadyController::class, 'saferSleepChecklist'])->name('ofsted-ready.safer-sleep-checklist');
    Route::get('/compliance/safeguarding', [App\Http\Controllers\SectionOverviewController::class, 'safeguarding'])->name('compliance.safeguarding');
    Route::get('/compliance/safeguarding/concerns', [App\Http\Controllers\SafeguardingConcernController::class, 'index'])->name('safeguarding.concerns.index');
    Route::post('/compliance/safeguarding/concerns', [App\Http\Controllers\SafeguardingConcernController::class, 'store'])->name('safeguarding.concerns.store');
    Route::get('/compliance/safeguarding/concerns/{concern}/edit', [App\Http\Controllers\SafeguardingConcernController::class, 'edit'])->name('safeguarding.concerns.edit');
    Route::put('/compliance/safeguarding/concerns/{concern}', [App\Http\Controllers\SafeguardingConcernController::class, 'update'])->name('safeguarding.concerns.update');
    Route::get('/compliance/safeguarding/concerns/{concern}/download', [App\Http\Controllers\SafeguardingConcernController::class, 'download'])->name('safeguarding.concerns.download');
    Route::get('/compliance/health-and-safety', [App\Http\Controllers\SectionOverviewController::class, 'healthSafety'])->name('compliance.health-safety');
    Route::get('/outings', [App\Http\Controllers\OutingController::class, 'index'])->name('outings.index');
    Route::get('/outings/register', [App\Http\Controllers\OutingController::class, 'register'])->name('outings.register');
    Route::get('/outings/cards', [App\Http\Controllers\OutingController::class, 'cards'])->name('outings.cards');
    Route::get('/outings/risk-assessments', [App\Http\Controllers\OutingController::class, 'riskAssessments'])->name('outings.risk-assessments');
    Route::get('/outings/checklist', [App\Http\Controllers\OutingController::class, 'checklist'])->name('outings.checklist');
    Route::get('/outings/create', [App\Http\Controllers\OutingController::class, 'create'])->name('outings.create');
    Route::post('/outings', [App\Http\Controllers\OutingController::class, 'store'])->name('outings.store');
    Route::get('/outings/{outing}/edit', [App\Http\Controllers\OutingController::class, 'edit'])->name('outings.edit');
    Route::put('/outings/{outing}', [App\Http\Controllers\OutingController::class, 'update'])->name('outings.update');
    Route::delete('/outings/{outing}', [App\Http\Controllers\OutingController::class, 'destroy'])->name('outings.destroy');
    Route::get('/outings/{outing}/register.pdf', [App\Http\Controllers\OutingController::class, 'downloadRegister'])->name('outings.register.download');
    Route::get('/outings/{outing}/card.pdf', [App\Http\Controllers\OutingController::class, 'downloadCard'])->name('outings.card.download');
    Route::get('/stock', [App\Http\Controllers\SectionOverviewController::class, 'stock'])->name('stock.index');
    Route::get('/stock/list', [App\Http\Controllers\SectionOverviewController::class, 'stockList'])->name('stock.list');
    Route::get('/stock/inventory', [App\Http\Controllers\SectionOverviewController::class, 'inventory'])->name('stock.inventory');
    Route::get('/stock/low-stock-alerts', [App\Http\Controllers\SectionOverviewController::class, 'lowStockAlerts'])->name('stock.low-stock-alerts');
    Route::get('/stock/export-stock-report', [App\Http\Controllers\SectionOverviewController::class, 'exportStockReport'])->name('stock.export-report');
    Route::get('/stock/orders', [App\Http\Controllers\SectionOverviewController::class, 'orders'])->name('stock.orders');
    Route::get('/finance', [App\Http\Controllers\SectionOverviewController::class, 'finance'])->name('finance.index');
    Route::get('/finance/invoices', [App\Http\Controllers\SectionOverviewController::class, 'financeInvoices'])->name('finance.invoices');
    Route::get('/finance/funding-codes', [App\Http\Controllers\SectionOverviewController::class, 'financeFundingCodes'])->name('finance.funding-codes');
    Route::get('/settings', [App\Http\Controllers\SectionOverviewController::class, 'settings'])->name('settings.index');
});

Route::get('/staff/invite/{token}', [App\Http\Controllers\StaffInvitationController::class, 'show'])->name('staff.invite.show');
Route::post('/staff/invite/{token}', [App\Http\Controllers\StaffInvitationController::class, 'store'])->name('staff.invite.store');
Route::post('/square/webhook', [App\Http\Controllers\BillingController::class, 'square_webhook'])->name('square.webhook');

Route::post('/staff/switch/{target}', [App\Http\Controllers\StaffSwitchController::class, 'switch'])
    ->name('staff.switch')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home')->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/home/alerts', [App\Http\Controllers\HomeController::class, 'alerts'])->name('home.alerts')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/home/feed', [App\Http\Controllers\HomeController::class, 'feed'])->name('home.feed')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/home/children', [App\Http\Controllers\HomeController::class, 'children'])->name('home.children')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/home/logs/clear', [App\Http\Controllers\HomeController::class, 'clearLogs'])->name('home.logs.clear')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports', [App\Http\Controllers\ReportsController::class, 'index'])->name('reports.index')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/summary', [App\Http\Controllers\ReportsController::class, 'summary'])->name('reports.summary')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/summary/export.csv', [App\Http\Controllers\ReportsController::class, 'summaryExportCsv'])->name('reports.summary.export.csv')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/attendance', [App\Http\Controllers\ReportsController::class, 'attendance'])->name('reports.attendance.index')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/attendance/data', [App\Http\Controllers\ReportsController::class, 'attendanceData'])->name('reports.attendance.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/attendance/export.csv', [App\Http\Controllers\ReportsController::class, 'attendanceExportCsv'])->name('reports.attendance.export.csv')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/attendance-sheet', [App\Http\Controllers\ReportsController::class, 'attendanceSheet'])->name('reports.attendance.sheet')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/print-customisation', [App\Http\Controllers\ReportsController::class, 'printCustomisation'])->name('reports.print-customisation')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/messages', [App\Http\Controllers\MessageController::class, 'store'])->name('messages.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/messages/{message}', [App\Http\Controllers\MessageController::class, 'show'])->name('messages.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/messages/{message}', [App\Http\Controllers\MessageController::class, 'update'])->name('messages.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/messages/{message}', [App\Http\Controllers\MessageController::class, 'destroy'])->name('messages.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/bottles', [App\Http\Controllers\BottleController::class, 'store'])->name('bottles.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/bottles/{bottle}', [App\Http\Controllers\BottleController::class, 'show'])->name('bottles.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/bottles/{bottle}', [App\Http\Controllers\BottleController::class, 'update'])->name('bottles.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/bottles/{bottle}', [App\Http\Controllers\BottleController::class, 'destroy'])->name('bottles.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/diapers', [App\Http\Controllers\DiaperController::class, 'store'])->name('diapers.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/diapers/{diaper}', [App\Http\Controllers\DiaperController::class, 'show'])->name('diapers.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/diapers/{diaper}', [App\Http\Controllers\DiaperController::class, 'update'])->name('diapers.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/diapers/{diaper}', [App\Http\Controllers\DiaperController::class, 'destroy'])->name('diapers.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/sleeps', [App\Http\Controllers\SleepController::class, 'store'])->name('sleeps.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/sleeps/stop-active', [App\Http\Controllers\SleepController::class, 'stopActive'])->name('sleeps.stopActive')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/sleeps/{sleep}', [App\Http\Controllers\SleepController::class, 'update'])->name('sleeps.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/sleeps/{sleep}', [App\Http\Controllers\SleepController::class, 'destroy'])->name('sleeps.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/activities', [App\Http\Controllers\ActivityController::class, 'store'])->name('activities.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/activities/{activity}', [App\Http\Controllers\ActivityController::class, 'update'])->name('activities.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/activities/{activity}', [App\Http\Controllers\ActivityController::class, 'destroy'])->name('activities.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/photos', [App\Http\Controllers\PhotoController::class, 'store'])->name('photos.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/photos/{photo}', [App\Http\Controllers\PhotoController::class, 'update'])->name('photos.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/photos/{photo}', [App\Http\Controllers\PhotoController::class, 'destroy'])->name('photos.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/photos/{photo}', [App\Http\Controllers\PhotoController::class, 'show'])->name('photos.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/signs', [App\Http\Controllers\SignController::class, 'store'])->name('signs.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/signs/{sign}', [App\Http\Controllers\SignController::class, 'update'])->name('signs.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/signs/{sign}', [App\Http\Controllers\SignController::class, 'destroy'])->name('signs.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/diaries', [App\Http\Controllers\DiaryController::class, 'store'])->name('diaries.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/diaries/{diary}', [App\Http\Controllers\DiaryController::class, 'update'])->name('diaries.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/diaries/{diary}', [App\Http\Controllers\DiaryController::class, 'destroy'])->name('diaries.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/diaries/{diary}', [App\Http\Controllers\DiaryController::class, 'show'])->name('diaries.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/solids', [App\Http\Controllers\SolidController::class, 'store'])->name('solids.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/solids/{solid}', [App\Http\Controllers\SolidController::class, 'update'])->name('solids.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/solids/{solid}', [App\Http\Controllers\SolidController::class, 'destroy'])->name('solids.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/solids/{solid}', [App\Http\Controllers\SolidController::class, 'show'])->name('solids.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/potties', [App\Http\Controllers\PottyController::class, 'store'])->name('potties.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/potties/{potty}', [App\Http\Controllers\PottyController::class, 'update'])->name('potties.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/potties/{potty}', [App\Http\Controllers\PottyController::class, 'destroy'])->name('potties.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/potties/{potty}', [App\Http\Controllers\PottyController::class, 'show'])->name('potties.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/cups', [App\Http\Controllers\CupController::class, 'store'])->name('cups.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/cups/{cup}', [App\Http\Controllers\CupController::class, 'update'])->name('cups.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/cups/{cup}', [App\Http\Controllers\CupController::class, 'destroy'])->name('cups.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/cups/{cup}', [App\Http\Controllers\CupController::class, 'show'])->name('cups.show')->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/staff-action-logs', [App\Http\Controllers\StaffActionLogController::class, 'index'])->name('staff-action-logs.index')->middleware(['auth', 'verified', 'nursery.subscription']);

// Route::get('/settings/notifications', [App\Http\Controllers\NotificationSettingsController::class, 'edit'])->name('settings.notifications.edit')->middleware(['auth', 'verified', 'nursery.subscription']);
// Route::put('/settings/notifications', [App\Http\Controllers\NotificationSettingsController::class, 'update'])->name('settings.notifications.update')->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/incidents', [App\Http\Controllers\Reports\IncidentReportController::class, 'index'])
    ->name('reports.incidents.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/incidents/export.csv', [App\Http\Controllers\Reports\IncidentReportController::class, 'exportCsv'])
    ->name('reports.incidents.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/incidents/export.pdf', [App\Http\Controllers\Reports\IncidentReportController::class, 'exportPdf'])
    ->name('reports.incidents.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/child-logs', [App\Http\Controllers\Reports\ChildLogReportController::class, 'index'])
    ->name('reports.child-logs.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/child-logs/export.csv', [App\Http\Controllers\Reports\ChildLogReportController::class, 'exportCsv'])
    ->name('reports.child-logs.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/child-logs/export.pdf', [App\Http\Controllers\Reports\ChildLogReportController::class, 'exportPdf'])
    ->name('reports.child-logs.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/staff-activity', [App\Http\Controllers\Reports\StaffActivityReportController::class, 'index'])
    ->name('reports.staff-activity.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/staff-activity/export.csv', [App\Http\Controllers\Reports\StaffActivityReportController::class, 'exportCsv'])
    ->name('reports.staff-activity.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/staff-activity/export.pdf', [App\Http\Controllers\Reports\StaffActivityReportController::class, 'exportPdf'])
    ->name('reports.staff-activity.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

// Attendance Exceptions report is disabled for now.

Route::get('/reports/medical-events', [App\Http\Controllers\Reports\MedicalEventsReportController::class, 'index'])
    ->name('reports.medical-events.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/medical-events/export.csv', [App\Http\Controllers\Reports\MedicalEventsReportController::class, 'exportCsv'])
    ->name('reports.medical-events.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/medical-events/export.pdf', [App\Http\Controllers\Reports\MedicalEventsReportController::class, 'exportPdf'])
    ->name('reports.medical-events.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/meals-intake', [App\Http\Controllers\Reports\MealsIntakeReportController::class, 'index'])
    ->name('reports.meals-intake.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/meals-intake/export.csv', [App\Http\Controllers\Reports\MealsIntakeReportController::class, 'exportCsv'])
    ->name('reports.meals-intake.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/meals-intake/export.pdf', [App\Http\Controllers\Reports\MealsIntakeReportController::class, 'exportPdf'])
    ->name('reports.meals-intake.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/sleep', [App\Http\Controllers\Reports\SleepReportController::class, 'index'])
    ->name('reports.sleep.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/sleep/export.csv', [App\Http\Controllers\Reports\SleepReportController::class, 'exportCsv'])
    ->name('reports.sleep.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/sleep/export.pdf', [App\Http\Controllers\Reports\SleepReportController::class, 'exportPdf'])
    ->name('reports.sleep.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/risk-compliance', [App\Http\Controllers\Reports\RiskAssessmentComplianceReportController::class, 'index'])
    ->name('reports.risk-compliance.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/risk-compliance/export.csv', [App\Http\Controllers\Reports\RiskAssessmentComplianceReportController::class, 'exportCsv'])
    ->name('reports.risk-compliance.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/risk-compliance/export.pdf', [App\Http\Controllers\Reports\RiskAssessmentComplianceReportController::class, 'exportPdf'])
    ->name('reports.risk-compliance.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/reports/parent-communication', [App\Http\Controllers\Reports\ParentCommunicationSummaryReportController::class, 'index'])
    ->name('reports.parent-communication.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/parent-communication/export.csv', [App\Http\Controllers\Reports\ParentCommunicationSummaryReportController::class, 'exportCsv'])
    ->name('reports.parent-communication.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/reports/parent-communication/export.pdf', [App\Http\Controllers\Reports\ParentCommunicationSummaryReportController::class, 'exportPdf'])
    ->name('reports.parent-communication.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/healths', [App\Http\Controllers\HealthController::class, 'store'])->name('healths.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/healths/{health}', [App\Http\Controllers\HealthController::class, 'update'])->name('healths.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/healths/{health}', [App\Http\Controllers\HealthController::class, 'destroy'])->name('healths.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/healths/{health}', [App\Http\Controllers\HealthController::class, 'show'])->name('healths.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/temperatures', [App\Http\Controllers\TemperatureController::class, 'store'])->name('temperatures.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/temperatures/{temperature}', [App\Http\Controllers\TemperatureController::class, 'update'])->name('temperatures.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/temperatures/{temperature}', [App\Http\Controllers\TemperatureController::class, 'destroy'])->name('temperatures.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/temperatures/{temperature}', [App\Http\Controllers\TemperatureController::class, 'show'])->name('temperatures.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/medicines', [App\Http\Controllers\MedicineController::class, 'store'])->name('medicines.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/medicines/{medicine}', [App\Http\Controllers\MedicineController::class, 'update'])->name('medicines.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/medicines/{medicine}', [App\Http\Controllers\MedicineController::class, 'destroy'])->name('medicines.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/medicines/{medicine}', [App\Http\Controllers\MedicineController::class, 'show'])->name('medicines.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/medicine-reminders', [App\Http\Controllers\MedicineReminderController::class, 'store'])->name('medicine-reminders.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/medicine-reminders/{medicineReminder}', [App\Http\Controllers\MedicineReminderController::class, 'update'])->name('medicine-reminders.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/medicine-reminders/{medicineReminder}', [App\Http\Controllers\MedicineReminderController::class, 'destroy'])->name('medicine-reminders.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/medicine-reminders/{medicineReminder}', [App\Http\Controllers\MedicineReminderController::class, 'show'])->name('medicine-reminders.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/vaccines', [App\Http\Controllers\VaccineController::class, 'store'])->name('vaccines.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/vaccines/{vaccine}', [App\Http\Controllers\VaccineController::class, 'update'])->name('vaccines.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/vaccines/{vaccine}', [App\Http\Controllers\VaccineController::class, 'destroy'])->name('vaccines.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/vaccines/{vaccine}', [App\Http\Controllers\VaccineController::class, 'show'])->name('vaccines.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/doctor-visits', [App\Http\Controllers\DoctorVisitController::class, 'store'])->name('doctor-visits.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/doctor-visits/{doctorVisit}', [App\Http\Controllers\DoctorVisitController::class, 'update'])->name('doctor-visits.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/doctor-visits/{doctorVisit}', [App\Http\Controllers\DoctorVisitController::class, 'destroy'])->name('doctor-visits.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/doctor-visits/{doctorVisit}', [App\Http\Controllers\DoctorVisitController::class, 'show'])->name('doctor-visits.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/heights', [App\Http\Controllers\HeightController::class, 'store'])->name('heights.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/heights/{height}', [App\Http\Controllers\HeightController::class, 'update'])->name('heights.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/heights/{height}', [App\Http\Controllers\HeightController::class, 'destroy'])->name('heights.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/heights/{height}', [App\Http\Controllers\HeightController::class, 'show'])->name('heights.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/weights', [App\Http\Controllers\WeightController::class, 'store'])->name('weights.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/weights/{weight}', [App\Http\Controllers\WeightController::class, 'update'])->name('weights.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/weights/{weight}', [App\Http\Controllers\WeightController::class, 'destroy'])->name('weights.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/weights/{weight}', [App\Http\Controllers\WeightController::class, 'show'])->name('weights.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/head-sizes', [App\Http\Controllers\HeadSizeController::class, 'store'])->name('head-sizes.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/head-sizes/{headSize}', [App\Http\Controllers\HeadSizeController::class, 'update'])->name('head-sizes.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/head-sizes/{headSize}', [App\Http\Controllers\HeadSizeController::class, 'destroy'])->name('head-sizes.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/head-sizes/{headSize}', [App\Http\Controllers\HeadSizeController::class, 'show'])->name('head-sizes.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/teethings', [App\Http\Controllers\TeethingController::class, 'store'])->name('teethings.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/teethings/{teething}', [App\Http\Controllers\TeethingController::class, 'update'])->name('teethings.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/teethings/{teething}', [App\Http\Controllers\TeethingController::class, 'destroy'])->name('teethings.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/teethings/{teething}', [App\Http\Controllers\TeethingController::class, 'show'])->name('teethings.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/moods', [App\Http\Controllers\MoodController::class, 'store'])->name('moods.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/moods/{mood}', [App\Http\Controllers\MoodController::class, 'update'])->name('moods.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/moods/{mood}', [App\Http\Controllers\MoodController::class, 'destroy'])->name('moods.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/moods/{mood}', [App\Http\Controllers\MoodController::class, 'show'])->name('moods.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/milestones', [App\Http\Controllers\MilestoneController::class, 'store'])->name('milestones.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/milestones/{milestone}', [App\Http\Controllers\MilestoneController::class, 'update'])->name('milestones.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/milestones/{milestone}', [App\Http\Controllers\MilestoneController::class, 'destroy'])->name('milestones.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/milestones/{milestone}', [App\Http\Controllers\MilestoneController::class, 'show'])->name('milestones.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/documents', [App\Http\Controllers\DocumentController::class, 'store'])->name('documents.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/documents/{document}', [App\Http\Controllers\DocumentController::class, 'update'])->name('documents.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/documents/{document}', [App\Http\Controllers\DocumentController::class, 'destroy'])->name('documents.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/documents/{document}/download', [App\Http\Controllers\DocumentController::class, 'download'])->name('documents.download')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/documents/{document}', [App\Http\Controllers\DocumentController::class, 'show'])->name('documents.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/incident-reports', [App\Http\Controllers\IncidentReportController::class, 'store'])->name('incident-reports.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/incident-reports/{incidentReport}', [App\Http\Controllers\IncidentReportController::class, 'update'])->name('incident-reports.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/incident-reports/{incidentReport}', [App\Http\Controllers\IncidentReportController::class, 'destroy'])->name('incident-reports.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/incident-reports/{incidentReport}/close', [App\Http\Controllers\IncidentReportController::class, 'close'])->name('incident-reports.close')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/incident-reports/{incidentReport}', [App\Http\Controllers\IncidentReportController::class, 'show'])->name('incident-reports.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/needs', [App\Http\Controllers\NeedController::class, 'store'])->name('needs.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/needs/{need}', [App\Http\Controllers\NeedController::class, 'update'])->name('needs.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/needs/{need}', [App\Http\Controllers\NeedController::class, 'destroy'])->name('needs.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/needs/{need}', [App\Http\Controllers\NeedController::class, 'show'])->name('needs.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/behaviors', [App\Http\Controllers\BehaviorController::class, 'store'])->name('behaviors.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/behaviors/{behavior}', [App\Http\Controllers\BehaviorController::class, 'update'])->name('behaviors.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/behaviors/{behavior}', [App\Http\Controllers\BehaviorController::class, 'destroy'])->name('behaviors.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/behaviors/{behavior}', [App\Http\Controllers\BehaviorController::class, 'show'])->name('behaviors.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/lessons', [App\Http\Controllers\LessonController::class, 'store'])->name('lessons.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/lessons/{lesson}', [App\Http\Controllers\LessonController::class, 'update'])->name('lessons.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/lessons/{lesson}', [App\Http\Controllers\LessonController::class, 'destroy'])->name('lessons.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/lessons/{lesson}', [App\Http\Controllers\LessonController::class, 'show'])->name('lessons.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/observations', [App\Http\Controllers\ObservationController::class, 'store'])->name('observations.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/observations/{observation}', [App\Http\Controllers\ObservationController::class, 'update'])->name('observations.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/observations/{observation}', [App\Http\Controllers\ObservationController::class, 'destroy'])->name('observations.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/observations/{observation}', [App\Http\Controllers\ObservationController::class, 'show'])->name('observations.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/name-to-faces', [App\Http\Controllers\NameToFaceController::class, 'store'])->name('name-to-faces.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/name-to-faces/{nameToFace}', [App\Http\Controllers\NameToFaceController::class, 'update'])->name('name-to-faces.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/name-to-faces/{nameToFace}', [App\Http\Controllers\NameToFaceController::class, 'destroy'])->name('name-to-faces.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/name-to-faces/{nameToFace}', [App\Http\Controllers\NameToFaceController::class, 'show'])->name('name-to-faces.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/nursings', [App\Http\Controllers\NursingController::class, 'store'])->name('nursings.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/nursings/{nursing}', [App\Http\Controllers\NursingController::class, 'update'])->name('nursings.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/nursings/{nursing}', [App\Http\Controllers\NursingController::class, 'destroy'])->name('nursings.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/nursings/{nursing}', [App\Http\Controllers\NursingController::class, 'show'])->name('nursings.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/pumpings', [App\Http\Controllers\PumpingController::class, 'store'])->name('pumpings.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/pumpings/{pumping}', [App\Http\Controllers\PumpingController::class, 'update'])->name('pumpings.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/pumpings/{pumping}', [App\Http\Controllers\PumpingController::class, 'destroy'])->name('pumpings.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/pumpings/{pumping}', [App\Http\Controllers\PumpingController::class, 'show'])->name('pumpings.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/baths', [App\Http\Controllers\BathController::class, 'store'])->name('baths.store')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/baths/{bath}', [App\Http\Controllers\BathController::class, 'update'])->name('baths.update')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/baths/{bath}', [App\Http\Controllers\BathController::class, 'destroy'])->name('baths.destroy')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/baths/{bath}', [App\Http\Controllers\BathController::class, 'show'])->name('baths.show')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/home/customize', [App\Http\Controllers\HomeController::class, 'customize'])->name('home.customize')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/home/customize', [App\Http\Controllers\HomeController::class, 'saveCustomize'])->name('home.customize.save')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/home/customize/copy', [App\Http\Controllers\HomeController::class, 'copyCustomize'])->name('home.customize.copy')->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/labels/customize', [App\Http\Controllers\CustomizeLabelsController::class, 'index'])->name('labels.customize')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/labels/customize', [App\Http\Controllers\CustomizeLabelsController::class, 'save'])->name('labels.customize.save')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/bottle', [App\Http\Controllers\CustomizeLabelsController::class, 'bottleData'])->name('labels.bottle.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/activity', [App\Http\Controllers\CustomizeLabelsController::class, 'activityData'])->name('labels.activity.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/solid', [App\Http\Controllers\CustomizeLabelsController::class, 'solidData'])->name('labels.solid.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/mood', [App\Http\Controllers\CustomizeLabelsController::class, 'moodData'])->name('labels.mood.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/milestone', [App\Http\Controllers\CustomizeLabelsController::class, 'milestoneData'])->name('labels.milestone.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/health', [App\Http\Controllers\CustomizeLabelsController::class, 'healthData'])->name('labels.health.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/cup', [App\Http\Controllers\CustomizeLabelsController::class, 'cupData'])->name('labels.cup.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/bath', [App\Http\Controllers\CustomizeLabelsController::class, 'bathData'])->name('labels.bath.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/need', [App\Http\Controllers\CustomizeLabelsController::class, 'needData'])->name('labels.need.data')->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/labels/behavior', [App\Http\Controllers\CustomizeLabelsController::class, 'behaviorData'])->name('labels.behavior.data')->middleware(['auth', 'verified', 'nursery.subscription']);

Route::resource('lesson-plans', App\Http\Controllers\LessonPlanController::class)
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/lesson-plans/{lessonPlan}/attachments/{index}/download', [App\Http\Controllers\LessonPlanController::class, 'downloadAttachment'])
    ->name('lesson-plans.attachments.download')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::post('/lesson-plans/{lessonPlan}/courses', [App\Http\Controllers\LessonPlanController::class, 'storeCourse'])
    ->name('lesson-plans.courses.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::post('/lesson-plans/reorder', [App\Http\Controllers\LessonPlanController::class, 'reorder'])
    ->name('lesson-plans.reorder')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::post('/lesson-plans/{lessonPlan}/courses/reorder', [App\Http\Controllers\LessonPlanController::class, 'reorderCourses'])
    ->name('lesson-plans.courses.reorder')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::put('/lesson-plans/{lessonPlan}/courses/{course}', [App\Http\Controllers\LessonPlanController::class, 'updateCourse'])
    ->name('lesson-plans.courses.update')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::delete('/lesson-plans/{lessonPlan}/courses/{course}', [App\Http\Controllers\LessonPlanController::class, 'destroyCourse'])
    ->name('lesson-plans.courses.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/low-stock', [App\Http\Controllers\LowStockController::class, 'index'])
    ->name('low-stock.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/low-stock/history', [App\Http\Controllers\LowStockController::class, 'history'])
    ->name('low-stock.history')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/low-stock/sent/{list}', [App\Http\Controllers\LowStockController::class, 'show'])
    ->name('low-stock.show')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/low-stock/{list}/export.csv', [App\Http\Controllers\LowStockController::class, 'exportCsv'])
    ->name('low-stock.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/low-stock/{list}/export.pdf', [App\Http\Controllers\LowStockController::class, 'exportPdf'])
    ->name('low-stock.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/low-stock/catalog-items', [App\Http\Controllers\LowStockController::class, 'storeCatalogItem'])
    ->name('low-stock.catalog-items.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/low-stock/catalog-items/{catalogItem}', [App\Http\Controllers\LowStockController::class, 'updateCatalogItem'])
    ->name('low-stock.catalog-items.update')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/low-stock/catalog-items/{catalogItem}', [App\Http\Controllers\LowStockController::class, 'deleteCatalogItem'])
    ->name('low-stock.catalog-items.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/low-stock/{list}/items', [App\Http\Controllers\LowStockController::class, 'addItem'])
    ->name('low-stock.items.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/low-stock/{list}/items/{item}', [App\Http\Controllers\LowStockController::class, 'deleteItem'])
    ->name('low-stock.items.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/low-stock/{list}/message', [App\Http\Controllers\LowStockController::class, 'updateMessage'])
    ->name('low-stock.message.update')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/low-stock/{list}/send', [App\Http\Controllers\LowStockController::class, 'send'])
    ->name('low-stock.send')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/low-stock/sent/{list}/resend', [App\Http\Controllers\LowStockController::class, 'resend'])
    ->name('low-stock.resend')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/low-stock/{list}/items/reorder', [App\Http\Controllers\LowStockController::class, 'reorderItems'])
    ->name('low-stock.items.reorder')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::resource('risk-assessment-items', App\Http\Controllers\RiskAssessmentItemController::class)
    ->except(['show'])
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/risk-assessment', [App\Http\Controllers\RiskAssessmentController::class, 'index'])
    ->name('risk-assessment.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/risk-assessment/upsert', [App\Http\Controllers\RiskAssessmentController::class, 'upsert'])
    ->name('risk-assessment.upsert')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

Route::get('/photo-pdfs', [App\Http\Controllers\PhotoPdfController::class, 'index'])
    ->name('photo-pdfs.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/photo-pdfs/drafts', [App\Http\Controllers\PhotoPdfController::class, 'storeDraft'])
    ->name('photo-pdfs.drafts.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/photo-pdfs/drafts/{photoPdfDraft}', [App\Http\Controllers\PhotoPdfController::class, 'destroyDraft'])
    ->name('photo-pdfs.drafts.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/photo-pdfs/generate', [App\Http\Controllers\PhotoPdfController::class, 'generate'])
    ->name('photo-pdfs.generate')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/photo-pdfs/history/{photoPdfHistory}/download', [App\Http\Controllers\PhotoPdfController::class, 'download'])
    ->name('photo-pdfs.history.download')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/photo-pdfs/history/{photoPdfHistory}', [App\Http\Controllers\PhotoPdfController::class, 'destroyHistory'])
    ->name('photo-pdfs.history.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

// New daily risk assessment log (separate from weekly report/checks).
Route::post('/risk-assessment-daily/upsert', [App\Http\Controllers\RiskAssessmentDailyController::class, 'upsert'])
    ->name('risk-assessment-daily.upsert')
    ->middleware(['auth', 'verified', 'nursery.subscription']);

// Daily Schedule legacy page kept available so old workflows/bookmarks do not disappear.
Route::get('/schedule', [App\Http\Controllers\DailyScheduleController::class, 'index'])
    ->name('schedules.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/schedule/slots', [App\Http\Controllers\DailyScheduleController::class, 'storeSlot'])
    ->name('schedules.slots.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/schedule/slots/{slot}', [App\Http\Controllers\DailyScheduleController::class, 'updateSlot'])
    ->name('schedules.slots.update')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/schedule/slots/{slot}', [App\Http\Controllers\DailyScheduleController::class, 'destroySlot'])
    ->name('schedules.slots.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/schedule/export.csv', [App\Http\Controllers\DailyScheduleController::class, 'exportCsv'])
    ->name('schedules.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/schedule/export.pdf', [App\Http\Controllers\DailyScheduleController::class, 'exportPdf'])
    ->name('schedules.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/schedule/{schedule}/share', [App\Http\Controllers\DailyScheduleController::class, 'ensureShareLink'])
    ->name('schedules.share.ensure')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/schedule/share/{token}', [App\Http\Controllers\DailyScheduleController::class, 'share'])
    ->name('schedules.share');

// Weekly Plan
Route::get('/weekly-plan', [App\Http\Controllers\WeeklyPlanController::class, 'index'])
    ->name('weekly-plans.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/weekly-plan/save', [App\Http\Controllers\WeeklyPlanController::class, 'save'])
    ->name('weekly-plans.save')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/weekly-plan/categories', [App\Http\Controllers\WeeklyPlanCategoryController::class, 'store'])
    ->name('weekly-plans.categories.store')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::put('/weekly-plan/categories/{category}', [App\Http\Controllers\WeeklyPlanCategoryController::class, 'update'])
    ->name('weekly-plans.categories.update')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/weekly-plan/categories/{category}', [App\Http\Controllers\WeeklyPlanCategoryController::class, 'destroy'])
    ->name('weekly-plans.categories.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/weekly-plan/categories/reorder', [App\Http\Controllers\WeeklyPlanCategoryController::class, 'reorder'])
    ->name('weekly-plans.categories.reorder')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/weekly-plan/export.csv', [App\Http\Controllers\WeeklyPlanController::class, 'exportCsv'])
    ->name('weekly-plans.export.csv')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/weekly-plan/export.pdf', [App\Http\Controllers\WeeklyPlanController::class, 'exportPdf'])
    ->name('weekly-plans.export.pdf')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/weekly-plan/{plan}/share', [App\Http\Controllers\WeeklyPlanController::class, 'ensureShareLink'])
    ->name('weekly-plans.share.ensure')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/weekly-plan/share/{token}', [App\Http\Controllers\WeeklyPlanController::class, 'share'])
    ->name('weekly-plans.share');
Route::get('/meal-menu', [App\Http\Controllers\NurseryMenuController::class, 'index'])
    ->name('meal-menus.index')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::post('/meal-menu/save', [App\Http\Controllers\NurseryMenuController::class, 'save'])
    ->name('meal-menus.save')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::delete('/meal-menu/{menu}', [App\Http\Controllers\NurseryMenuController::class, 'destroy'])
    ->name('meal-menus.destroy')
    ->middleware(['auth', 'verified', 'nursery.subscription']);
Route::get('/activities/{activity}', [App\Http\Controllers\ActivityController::class, 'show'])->name('activities.show')->middleware(['auth', 'verified', 'nursery.subscription']);
