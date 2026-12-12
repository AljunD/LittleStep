<?php

use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChecklistController;
use App\Http\Controllers\ChildrenController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GuardianController;
use App\Http\Controllers\LogsController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\SettingsController;
use App\Support\GuardianAppLink;
use App\Support\SafeMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// The site root opens the teacher portal: the dashboard when signed in, otherwise the sign-in page.
Route::get('/', function (Request $request) {
    return redirect()->route($request->user() ? 'dashboard' : 'login');
})->name('home');

// Public privacy policy: linked from the sign-in pages, the guardian app and the Google Play listing.
Route::view('/privacy', 'privacy')->name('privacy');

Route::prefix('auth')->group(function () {
    // Signed-in users are sent to the dashboard instead of seeing the sign-in, registration and password pages again.
    Route::middleware('guest')->group(function () {
        Route::get('/register', [AuthController::class, 'showRegisterForm'])->name('auth.register.form');
        Route::post('/register', [AuthController::class, 'register'])
            ->middleware('throttle:5,1')
            ->name('auth.register.submit');

        Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')
            ->name('auth.login.submit');

        Route::get('/forgot-password', [AuthController::class, 'showForgotPasswordForm'])->name('auth.password.request');
        Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])
            ->middleware('throttle:5,1')
            ->name('auth.password.email');

        Route::get('/reset-password/{token}', [AuthController::class, 'showResetForm'])->name('password.reset');

        Route::post('/reset-password', [AuthController::class, 'reset'])
            ->middleware('throttle:5,1')
            ->name('auth.password.update');
    });

    Route::post('/logout', [AuthController::class, 'logout'])
        ->middleware('auth')
        ->name('auth.logout');
});

Route::get('/email/verify', function () {
    return view('emails.verify-notice');
})->middleware('auth')->name('verification.notice');

Route::get('/email/verify/{id}/{hash}', [AuthController::class, 'verify'])
    ->middleware('signed')
    ->name('verification.verify');

Route::post('/email/verification-notification', function (Request $request) {
    if (! SafeMail::attempt(fn () => $request->user()->sendEmailVerificationNotification())) {
        return back()->with('error', 'The verification email could not be sent because the mail server could not be reached. Please try again later.');
    }

    return back()->with('success', 'Verification link sent!');
})->middleware(['auth', 'throttle:6,1'])->name('verification.send');

Route::get('/email/confirmation', function () {
    return view('emails.verified');
})->name('verification.confirmation');

Route::get('/guardian/email/confirmation', function () {
    return view('emails.guardian-verified', [
        'appLoginUrl' => GuardianAppLink::verifiedLoginUrl(),
        'openAppAutomatically' => session()->has('status'),
    ]);
})->name('guardian.verification.confirmation');

// Where a guardian who reset a forgotten password lands: they sign in in the app, not on the teachers' sign-in page.
Route::get('/guardian/password/changed', function () {
    return view('auth.guardian-password-changed', ['appLoginUrl' => GuardianAppLink::loginUrl()]);
})->name('guardian.password.changed');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'teacher'])
    ->name('dashboard');

// Asked by a teacher page that stays open (resources/js/session-guard.js): still signed in, and with which form token?
Route::get('/session', fn () => response()->json(['token' => csrf_token()])->header('Cache-Control', 'no-store'))
    ->middleware(['auth', 'verified', 'teacher'])
    ->name('session.check');

Route::prefix('guardians')->middleware(['auth', 'verified', 'teacher'])->group(function () {

    Route::get('/', [GuardianController::class, 'index'])->name('guardians.index');
    Route::get('/create', [GuardianController::class, 'create'])->name('guardians.create');
    // Adding a guardian or changing their email sends mail from the center's account, so both are rate limited.
    Route::post('/', [GuardianController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('guardians.store');

    Route::get('/{id}/create-child', [GuardianController::class, 'createChild'])->name('guardians.create-child');
    Route::post('/{id}/store-child', [GuardianController::class, 'storeChild'])->name('guardians.store-child');
    Route::delete('/{guardianId}/child/{childId}', [GuardianController::class, 'unlinkChild'])->name('guardians.unlink-child');

    Route::get('/{id}/archive-child', [GuardianController::class, 'archiveChild'])->name('guardians.archive-child');

    Route::get('/{id}', [GuardianController::class, 'show'])->name('guardians.show');
    Route::get('/{id}/edit', [GuardianController::class, 'edit'])->name('guardians.edit');
    Route::put('/{id}', [GuardianController::class, 'update'])
        ->middleware('throttle:10,1')
        ->name('guardians.update');
    Route::delete('/{id}', [GuardianController::class, 'destroy'])->name('guardians.destroy');
    Route::post('/{id}/resend-verification', [GuardianController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('guardians.resend-verification');
    Route::post('/{id}/reset-password', [GuardianController::class, 'resetPassword'])
        ->middleware('throttle:6,1')
        ->name('guardians.reset-password');
});

Route::middleware(['auth', 'verified', 'teacher'])->group(function () {

    Route::resource('children', ChildrenController::class)->except(['create', 'store']);
    Route::get('/children/{id}/photo', [ChildrenController::class, 'photo'])->name('children.photo');
});

Route::prefix('checklist')->middleware(['auth', 'verified', 'teacher'])->group(function () {
    Route::get('/', [ChecklistController::class, 'index'])->name('checklist.index');
    Route::get('/{checklistItem}/edit', [ChecklistController::class, 'edit'])->name('checklist.edit');
    Route::put('/{checklistItem}', [ChecklistController::class, 'update'])->name('checklist.update');
});

Route::prefix('archive')->middleware(['auth', 'verified', 'teacher'])->group(function () {
    Route::get('/', [ArchiveController::class, 'index'])->name('archives.index');
    Route::patch('/{id}/restore', [ArchiveController::class, 'restore'])->name('guardians.restore');

    Route::patch('/child/{id}/restore', [ArchiveController::class, 'restoreChild'])->name('children.restore');
});

Route::prefix('progress')->middleware(['auth', 'verified', 'teacher'])->group(function () {
    Route::get('/', [ProgressController::class, 'index'])
        ->name('progress.index');

    Route::get('/select-domain/{child_id?}', [ProgressController::class, 'selectDomain'])
        ->name('progress.select-domain');

    Route::get('/create/{child_id?}', [ProgressController::class, 'create'])
        ->name('progress.create');

    Route::get('/add-observation/{child_id?}', [ProgressController::class, 'addObservation'])
        ->name('progress.add-observation');

    Route::post('/store-observation', [ProgressController::class, 'storeObservation'])
        ->name('progress.observation.store');

    Route::get('/show/{id?}', [ProgressController::class, 'show'])
        ->name('progress.show');

    Route::get('/{progressRecord}/download-pdf', [ProgressController::class, 'downloadPdf'])
        ->name('progress.download-pdf');

    Route::get('/edit/{id?}', [ProgressController::class, 'edit'])
        ->name('progress.edit');

    Route::put('/edit/{id}', [ProgressController::class, 'update'])
        ->name('progress.update');

    Route::post('/store', [ProgressController::class, 'store'])
        ->name('progress.store');

    Route::post('/preview', [ProgressController::class, 'preview'])
        ->middleware('throttle:120,1')
        ->name('progress.preview');
});

Route::prefix('logs')->middleware(['auth', 'verified', 'teacher'])->group(function () {
    Route::get('/', [LogsController::class, 'index'])->name('logs.index');
    Route::get('/export', [LogsController::class, 'export'])
        ->middleware('throttle:10,1')
        ->name('logs.export');
    Route::post('/confirm-sign-ins', [LogsController::class, 'confirmSignIns'])->name('logs.confirm-sign-ins');
    Route::get('/{log}', [LogsController::class, 'show'])->whereNumber('log')->name('logs.show');
});

Route::prefix('settings')->middleware(['auth', 'verified', 'teacher'])->group(function () {
    Route::redirect('/', '/settings/profile')->name('settings.index');
    Route::get('/profile', [SettingsController::class, 'profile'])->name('settings.profile');
    Route::get('/profile/edit', [SettingsController::class, 'editProfile'])->name('settings.profile.edit');
    Route::put('/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::get('/help', [SettingsController::class, 'help'])->name('settings.help');
    Route::put('/password', [SettingsController::class, 'updatePassword'])
        ->middleware('throttle:5,1')
        ->name('settings.password.update');
    Route::get('/display', [SettingsController::class, 'display'])->name('settings.display');
    Route::put('/display', [SettingsController::class, 'updateDisplay'])->name('settings.display.update');
});
