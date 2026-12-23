<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChildProfileController;
use App\Http\Controllers\CommunicationController;
use App\Http\Controllers\MchatQuestionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScreeningController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;

/*
| AESSS routes. Pages for parents run behind jwt:PARENT and pages for NGO staff
| behind jwt:NGO_STAFF (AuthenticateJWT, P001).
*/

// ================================================================ P001 public pages
Route::view('/', 'welcome')->name('home');  
Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, \App\Http\Middleware\SetLocale::LOCALES, true), 404);
    session(['locale' => $locale]);

    return back();
})->name('language.switch');                                   // Fig. 6.2.1.1

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.submit');

Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'registerUser'])->name('register.submit');

Route::get('/auth/google', [AuthController::class, 'loginWithGoogle'])->name('google.redirect');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('google.callback');

Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');
Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:5,1')->name('password.email');
// The name "password.reset" is required by Laravel's reset-link email.
Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('password.update');

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ================================================================ Parent Portal
Route::middleware('jwt:PARENT')->group(function () {
    // ---- P001 UC02 Manage Profile
    Route::get('/parent/dashboard', [ChildProfileController::class, 'showDashboard'])->name('parent.dashboard');
    Route::get('/children', [ChildProfileController::class, 'listChildren'])->name('children.index');
    Route::get('/children/create', [ChildProfileController::class, 'showAddForm'])->name('children.create');
    Route::post('/children', [ChildProfileController::class, 'addChild'])->name('children.store');
    Route::get('/children/{childID}', [ChildProfileController::class, 'viewChildProfile'])->whereNumber('childID')->name('children.show');
    Route::get('/children/{childID}/edit', [ChildProfileController::class, 'showEditForm'])->whereNumber('childID')->name('children.edit');
    Route::put('/children/{childID}', [ChildProfileController::class, 'editChild'])->whereNumber('childID')->name('children.update');
    Route::delete('/children/{childID}', [ChildProfileController::class, 'deleteChild'])->whereNumber('childID')->name('children.destroy');
    Route::get('/profile', [ProfileController::class, 'showProfile'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'showEditForm'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');

    // ---- P002 UC03 M-CHAT-R Test, UC04 View Result
    Route::get('/screening', [ScreeningController::class, 'displayChildList'])->name('screening.index');
    Route::get('/screening/{childID}', [ScreeningController::class, 'startTest'])->whereNumber('childID')->name('screening.start');
    Route::post('/screening/{childID}', [ScreeningController::class, 'submitTest'])->whereNumber('childID')->name('screening.submit');
    Route::get('/screening/result/{testID}', [ScreeningController::class, 'displayRiskResult'])->whereNumber('testID')->name('screening.result');

    // ---- P003 UC05 Communicate, UC06 View Log
    Route::get('/communication', [CommunicationController::class, 'displayChildList'])->name('communication.index');
    Route::get('/communication/{childID}', [CommunicationController::class, 'openAACBoard'])->whereNumber('childID')->name('communication.board');
    Route::post('/communication/{childID}/tap', [CommunicationController::class, 'tapCard'])->whereNumber('childID')->name('communication.tap');
    Route::get('/communication/{childID}/cards/create', [CommunicationController::class, 'showUploadForm'])->whereNumber('childID')->name('communication.upload');
    Route::post('/communication/{childID}/cards', [CommunicationController::class, 'uploadPictureCard'])->whereNumber('childID')->name('communication.upload.store');
    Route::get('/communication/{childID}/history', [CommunicationController::class, 'getLogs'])->whereNumber('childID')->name('communication.history');

    // ---- P004 UC08 Receive Reminder
    Route::get('/notifications', [NotificationController::class, 'getParentNotifications'])->name('notifications.index');
    Route::patch('/notifications/{notificationID}/read', [NotificationController::class, 'markNotificationAsRead'])->whereNumber('notificationID')->name('notifications.read');
    Route::delete('/notifications/{notificationID}', [NotificationController::class, 'deleteNotification'])->whereNumber('notificationID')->name('notifications.destroy');
});

// ================================================================ NGO Admin Portal
Route::middleware('jwt:NGO_STAFF')->group(function () {
    // ---- P004 UC07 View Statistics
    Route::get('/ngo/dashboard', [AnalyticsController::class, 'showDashboard'])->name('ngo.dashboard');
    Route::get('/ngo/statistics', [AnalyticsController::class, 'viewStatistics'])->name('ngo.statistics');
    Route::get('/staff/profile', [ProfileController::class, 'showStaffProfile'])->name('staff.profile');

    // ---- P004 UC09 Send Custom Notification
    Route::get('/ngo/notifications/create', [NotificationController::class, 'showStaffNotificationForm'])
        ->name('ngo.notifications.create');

    Route::post('/ngo/notifications', [NotificationController::class, 'storeStaffNotification'])
        ->name('ngo.notifications.store');

    // ---- P002 M-CHAT-R questions, edited by NGO staff
    Route::get('/ngo/questions', [MchatQuestionController::class, 'listQuestions'])->name('ngo.questions.index');
    Route::get('/ngo/questions/create', [MchatQuestionController::class, 'showAddForm'])->name('ngo.questions.create');
    Route::post('/ngo/questions', [MchatQuestionController::class, 'addQuestion'])->name('ngo.questions.store');
    Route::put('/ngo/questions/scoring', [MchatQuestionController::class, 'updateScoring'])->name('ngo.questions.scoring');
    Route::post('/ngo/questions/reset', [MchatQuestionController::class, 'resetToOfficial'])->name('ngo.questions.reset');
    Route::get('/ngo/questions/{questionID}/edit', [MchatQuestionController::class, 'showEditForm'])->whereNumber('questionID')->name('ngo.questions.edit');
    Route::put('/ngo/questions/{questionID}', [MchatQuestionController::class, 'editQuestion'])->whereNumber('questionID')->name('ngo.questions.update');
    Route::patch('/ngo/questions/{questionID}/toggle', [MchatQuestionController::class, 'toggleQuestion'])->whereNumber('questionID')->name('ngo.questions.toggle');
    Route::patch('/ngo/questions/{questionID}/move', [MchatQuestionController::class, 'moveQuestion'])->whereNumber('questionID')->name('ngo.questions.move');
    Route::delete('/ngo/questions/{questionID}', [MchatQuestionController::class, 'deleteQuestion'])->whereNumber('questionID')->name('ngo.questions.destroy');
});

// ================================================================ Added: reports, NGO records, therapists
Route::middleware('jwt:PARENT')->group(function () {
    // Parent: view and download screening reports
    Route::get('/reports', [\App\Http\Controllers\ParentReportController::class, 'listReports'])->name('reports.index');
    Route::get('/reports/{testID}', [\App\Http\Controllers\ParentReportController::class, 'showReport'])->whereNumber('testID')->name('reports.show');
    Route::get('/reports/{testID}/download', [\App\Http\Controllers\ParentReportController::class, 'downloadReport'])->whereNumber('testID')->name('reports.download');
});

Route::middleware('jwt:NGO_STAFF')->group(function () {
    // NGO: children, screening records and follow-ups
    Route::get('/ngo/children', [\App\Http\Controllers\NgoChildController::class, 'listChildren'])->name('ngo.children.index');
    Route::get('/ngo/children/{childID}', [\App\Http\Controllers\NgoChildController::class, 'showChild'])->whereNumber('childID')->name('ngo.children.show');
    Route::get('/ngo/children/{childID}/record.pdf', [\App\Http\Controllers\NgoChildController::class, 'downloadRecord'])->whereNumber('childID')->name('ngo.children.record');
    Route::post('/ngo/children/{childID}/therapist', [\App\Http\Controllers\NgoChildController::class, 'assignTherapist'])->whereNumber('childID')->name('ngo.children.assign');
    Route::delete('/ngo/children/{childID}/therapist', [\App\Http\Controllers\NgoChildController::class, 'unassignTherapist'])->whereNumber('childID')->name('ngo.children.unassign');
    Route::post('/ngo/children/{childID}/follow-up', [\App\Http\Controllers\NgoChildController::class, 'sendFollowUp'])->whereNumber('childID')->name('ngo.children.followup');

    // NGO: Excel export and PDF reports
    Route::get('/ngo/export', [\App\Http\Controllers\NgoReportController::class, 'exportExcel'])->name('ngo.export');
    Route::get('/ngo/report', [\App\Http\Controllers\NgoReportController::class, 'downloadReport'])->name('ngo.report');

    // NGO: therapists
    Route::get('/ngo/therapists', [\App\Http\Controllers\TherapistController::class, 'listTherapists'])->name('ngo.therapists.index');
    Route::get('/ngo/therapists/create', [\App\Http\Controllers\TherapistController::class, 'showAddForm'])->name('ngo.therapists.create');
    Route::post('/ngo/therapists', [\App\Http\Controllers\TherapistController::class, 'addTherapist'])->name('ngo.therapists.store');
    Route::get('/ngo/therapists/{therapistID}', [\App\Http\Controllers\TherapistController::class, 'showTherapist'])->whereNumber('therapistID')->name('ngo.therapists.show');
    Route::get('/ngo/therapists/{therapistID}/edit', [\App\Http\Controllers\TherapistController::class, 'showEditForm'])->whereNumber('therapistID')->name('ngo.therapists.edit');
    Route::put('/ngo/therapists/{therapistID}', [\App\Http\Controllers\TherapistController::class, 'editTherapist'])->whereNumber('therapistID')->name('ngo.therapists.update');
    Route::patch('/ngo/therapists/{therapistID}/toggle', [\App\Http\Controllers\TherapistController::class, 'toggleTherapist'])->whereNumber('therapistID')->name('ngo.therapists.toggle');
});

// ================================================================ Added: notifications, email verification, AAC personalisation, therapist portal
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\StaffInboxController;

// Email verification link (works without logging in; the link is signed and expires).
Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->whereNumber('id')->middleware(['signed', 'throttle:6,1'])->name('verification.verify');

Route::middleware('jwt:PARENT')->group(function () {
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])->middleware('throttle:3,1')->name('verification.send');

    // Notifications: mark all as read, restore deleted, preferences
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    Route::post('/notifications/bulk', [NotificationController::class, 'bulkAction'])->name('notifications.bulk');
    Route::patch('/notifications/{notificationID}/restore', [NotificationController::class, 'restoreNotification'])->whereNumber('notificationID')->name('notifications.restore');
    Route::get('/notifications/preferences', [NotificationController::class, 'showPreferences'])->name('notifications.preferences');
    Route::put('/notifications/preferences', [NotificationController::class, 'updatePreferences'])->name('notifications.preferences.update');

    // Compare two screenings
    Route::get('/reports/compare', [\App\Http\Controllers\ParentReportController::class, 'compareReports'])->name('reports.compare');
    // All screening records + distribution details of one child (?format=pdf|xlsx)
    Route::get('/reports/child/{childID}/records', [\App\Http\Controllers\ParentReportController::class, 'downloadChildRecords'])->whereNumber('childID')->name('reports.child');

    // AAC board personalisation and custom cards
    Route::post('/communication/{childID}/cards/{cardID}/favourite', [CommunicationController::class, 'toggleFavourite'])->whereNumber(['childID', 'cardID'])->name('communication.favourite');
    Route::post('/communication/{childID}/cards/{cardID}/hide', [CommunicationController::class, 'toggleHidden'])->whereNumber(['childID', 'cardID'])->name('communication.hide');
    Route::get('/communication/{childID}/my-cards', [CommunicationController::class, 'manageCards'])->whereNumber('childID')->name('communication.cards');
    Route::get('/communication/{childID}/cards/{cardID}/edit', [CommunicationController::class, 'showEditCard'])->whereNumber(['childID', 'cardID'])->name('communication.cards.edit');
    Route::put('/communication/{childID}/cards/{cardID}', [CommunicationController::class, 'updateCard'])->whereNumber(['childID', 'cardID'])->name('communication.cards.update');
    Route::delete('/communication/{childID}/cards/{cardID}', [CommunicationController::class, 'removeCard'])->whereNumber(['childID', 'cardID'])->name('communication.cards.destroy');
});

Route::middleware('jwt:NGO_STAFF')->group(function () {
    // NGO notification inbox
    Route::get('/ngo/inbox', [StaffInboxController::class, 'index'])->name('ngo.inbox.index');
    Route::post('/ngo/inbox/{id}/open', [StaffInboxController::class, 'open'])->whereNumber('id')->name('ngo.inbox.open');
    Route::patch('/ngo/inbox/{id}/read', [StaffInboxController::class, 'markRead'])->whereNumber('id')->name('ngo.inbox.read');
    Route::patch('/ngo/inbox/read-all', [StaffInboxController::class, 'markAllRead'])->name('ngo.inbox.readAll');
    Route::post('/ngo/inbox/bulk', [StaffInboxController::class, 'bulkAction'])->name('ngo.inbox.bulk');

    // Therapists work under the NGO (no therapist accounts): caseload report and screening PDFs
    Route::get('/ngo/therapists/{therapistID}/report.pdf', [\App\Http\Controllers\TherapistController::class, 'downloadCaseload'])->whereNumber('therapistID')->name('ngo.therapists.report');
    Route::get('/ngo/children/{childID}/tests/{testID}.pdf', [\App\Http\Controllers\NgoChildController::class, 'downloadTest'])->whereNumber(['childID', 'testID'])->name('ngo.children.test');
});

// ================================================================ P003 Child Mode (child opens the board alone)
use App\Http\Controllers\KidModeController;

// Parent: set up Child Mode (PIN, link, Home-screen steps).
Route::middleware('jwt:PARENT')->group(function () {
    Route::get('/communication/{childID}/child-mode', [KidModeController::class, 'settings'])->whereNumber('childID')->name('kid.settings');
    Route::post('/communication/{childID}/child-mode', [KidModeController::class, 'save'])->whereNumber('childID')->name('kid.save');
    Route::post('/communication/{childID}/child-mode/renew', [KidModeController::class, 'renew'])->whereNumber('childID')->name('kid.renew');
    Route::delete('/communication/{childID}/child-mode', [KidModeController::class, 'disable'])->whereNumber('childID')->name('kid.disable');
});

// Child: the locked board. Works only with the secret token in the link, for that one child.
// tap and exit skip the CSRF check because a board left open on a tablet can outlive the session.
Route::prefix('play/{token}')->where(['token' => '[A-Za-z0-9]{32,64}'])->group(function () {
    Route::get('/', [KidModeController::class, 'play'])->name('kid.play');
    Route::get('/manifest.webmanifest', [KidModeController::class, 'manifest'])->name('kid.manifest');
    Route::get('/sw.js', [KidModeController::class, 'serviceWorker'])->name('kid.sw');
    Route::post('/tap', [KidModeController::class, 'tap'])->middleware('throttle:120,1')->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->name('kid.tap');
    Route::post('/exit', [KidModeController::class, 'exit'])->middleware('throttle:6,1')->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->name('kid.exit');
});
