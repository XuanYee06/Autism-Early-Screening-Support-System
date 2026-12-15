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
