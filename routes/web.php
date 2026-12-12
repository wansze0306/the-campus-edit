<?php

use App\Http\Controllers\Admin\EventApprovalController;
use App\Http\Controllers\Admin\EventCategoryController;
use App\Http\Controllers\Admin\OrganisationController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\Admin\VenueController;
use App\Http\Controllers\Attendance\AttendanceDashboardController;
use App\Http\Controllers\Attendance\AttendanceRecordController;
use App\Http\Controllers\Attendance\ManualCheckInController;
use App\Http\Controllers\Attendance\QrScanController;
use App\Http\Controllers\Attendance\StudentAttendanceController;
use App\Http\Controllers\Attendance\StudentAttendanceQrController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\EventManagement\EventController;
use App\Http\Controllers\EventManagement\EventDashboardController;
use App\Http\Controllers\EventManagement\EventWorkflowController;
use App\Http\Controllers\EventRegistration\ParticipantController;
use App\Http\Controllers\EventRegistration\RegistrationController;
use App\Http\Controllers\EventRegistration\RegistrationVerificationController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicEventController;
use App\Models\Registration;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

// Main Homepage (published events supplied by Module 1)
Route::get('/', HomeController::class)->name('home');

// Public event directory (Module 1): published events only, no login required
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [PublicEventController::class, 'show'])->whereNumber('event')->name('events.show');

// =====================================
// AUTHENTICATION ROUTES
// =====================================

Route::middleware('guest')->group(function () {

    // Registration
    Route::get('/register', [
        RegisteredUserController::class,
        'create',
    ])->name('register');

    Route::post('/register', [
        RegisteredUserController::class,
        'store',
    ])->name('register.store');

    // Login
    Route::get('/login', [
        AuthenticatedSessionController::class,
        'create',
    ])->name('login');

    Route::post('/login', [
        AuthenticatedSessionController::class,
        'store',
    ])->name('login.store');

});

// Logout - only authenticated users
Route::post('/logout', [
    AuthenticatedSessionController::class,
    'destroy',
])->middleware('auth')->name('logout');

// =====================================
// USER MANAGEMENT (MODULE 4)
// =====================================

Route::middleware('auth')->group(function () {

    // Profile management for every signed-in user
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password.update');

});

Route::middleware(['auth', 'role:'.Role::ADMINISTRATOR])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/create', [UserManagementController::class, 'create'])->name('users.create');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}/role', [UserManagementController::class, 'updateRole'])->name('users.role.update');

        // Module 1 - Event Management: reference data and approvals
        Route::get('/approvals', [EventApprovalController::class, 'index'])->name('approvals.index');
        Route::resource('categories', EventCategoryController::class)->except('show');
        Route::resource('venues', VenueController::class)->except('show');
        Route::resource('organisations', OrganisationController::class);
        Route::post('/organisations/{organisation}/members', [OrganisationController::class, 'addMember'])->name('organisations.members.store');
        Route::delete('/organisations/{organisation}/members/{member}', [OrganisationController::class, 'removeMember'])->name('organisations.members.destroy');

    });

// =====================================
// EVENT MANAGEMENT (MODULE 1)
// =====================================

Route::middleware(['auth', 'role:'.implode(',', [Role::ADMINISTRATOR, Role::CLUB_REPRESENTATIVE, Role::EXTERNAL_ORGANISATION])])
    ->prefix('manage')
    ->name('manage.')
    ->group(function () {

        Route::get('/', EventDashboardController::class)->name('dashboard');
        Route::resource('events', EventController::class);

        Route::post('/events/{event}/submit', [EventWorkflowController::class, 'submit'])->name('events.submit');
        Route::post('/events/{event}/publish', [EventWorkflowController::class, 'publish'])->name('events.publish');
        Route::post('/events/{event}/approve', [EventWorkflowController::class, 'approve'])->name('events.approve');
        Route::post('/events/{event}/reject', [EventWorkflowController::class, 'reject'])->name('events.reject');
        Route::post('/events/{event}/cancel', [EventWorkflowController::class, 'cancel'])->name('events.cancel');
        Route::post('/events/{event}/duplicate', [EventController::class, 'duplicate'])->name('events.duplicate');

        // Module 2 - Event Registration: participant list (owning organisation and administrators)
        Route::get('/events/{event}/participants', [ParticipantController::class, 'index'])->name('events.participants');
        Route::get('/events/{event}/participants/export', [ParticipantController::class, 'export'])
            ->middleware('throttle:20,1')
            ->name('events.participants.export');

        // Module 3 - Attendance Management (added by Module 3): dashboard, manual check-in and corrections
        Route::get('/events/{event}/attendance', [AttendanceDashboardController::class, 'index'])->name('events.attendance.index');
        Route::get('/events/{event}/attendance/check-in/{registrationId}', [ManualCheckInController::class, 'create'])
            ->whereNumber('registrationId')
            ->name('events.attendance.check-in.create');
        Route::post('/events/{event}/attendance/check-in', [ManualCheckInController::class, 'store'])
            ->middleware('throttle:60,1')
            ->name('events.attendance.check-in.store');
        Route::get('/events/{event}/attendance/records', [AttendanceRecordController::class, 'index'])->name('events.attendance.records');
        Route::get('/events/{event}/attendance/records/{attendance}/correct', [AttendanceRecordController::class, 'edit'])
            ->name('events.attendance.correct.edit');
        Route::post('/events/{event}/attendance/records/{attendance}/correct', [AttendanceRecordController::class, 'update'])
            ->middleware('throttle:30,1')
            ->name('events.attendance.correct.update');

        // Module 3 - Attendance Management (added by Module 3): QR scanner (preview does not consume; confirm does)
        Route::get('/events/{event}/attendance/scan', [QrScanController::class, 'show'])->name('events.attendance.scan');
        Route::post('/events/{event}/attendance/scan/preview', [QrScanController::class, 'preview'])
            ->middleware('throttle:60,1')
            ->name('events.attendance.scan.preview');
        Route::post('/events/{event}/attendance/scan/confirm', [QrScanController::class, 'confirm'])
            ->middleware('throttle:60,1')
            ->name('events.attendance.scan.confirm');

    });

// =====================================
// EVENT REGISTRATION (MODULE 2)
// =====================================

// Public confirmation page opened from the registration QR code
Route::get('/registrations/verify/{code}', [RegistrationVerificationController::class, 'show'])
    ->where('code', Registration::CODE_PATTERN)
    ->middleware('throttle:30,1')
    ->name('registrations.verify');

Route::middleware('auth')->group(function () {

    // Registration review (reads only). Guests sign in first and return here.
    Route::get('/events/{event}/register', [RegistrationController::class, 'start'])->whereNumber('event')->name('events.registration.start');
    Route::post('/events/{event}/registrations', [RegistrationController::class, 'store'])
        ->whereNumber('event')
        ->middleware('throttle:10,1')
        ->name('events.registrations.store');

    Route::get('/my/registrations', [RegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/my/registrations/{registration}', [RegistrationController::class, 'show'])->whereNumber('registration')->name('registrations.show');
    Route::get('/my/registrations/{registration}/confirmed', [RegistrationController::class, 'success'])->whereNumber('registration')->name('registrations.success');
    Route::get('/my/registrations/{registration}/download', [RegistrationController::class, 'download'])->whereNumber('registration')->name('registrations.download');
    // Cancellation: GET shows the confirmation page only; POST cancels.
    Route::get('/my/registrations/{registration}/cancel', [RegistrationController::class, 'confirmCancel'])->whereNumber('registration')->name('registrations.cancel.confirm');
    Route::post('/my/registrations/{registration}/cancel', [RegistrationController::class, 'cancel'])->whereNumber('registration')->name('registrations.cancel');

    // Module 3 - Attendance Management (added by Module 3): student attendance list and QR (separate from the registration QR)
    Route::get('/my/attendance', [StudentAttendanceController::class, 'index'])->name('attendance.mine');
    Route::get('/my/registrations/{registration}/attendance-qr', [StudentAttendanceQrController::class, 'show'])
        ->whereNumber('registration')
        ->name('registrations.attendance-qr.show');
    Route::post('/my/registrations/{registration}/attendance-qr/refresh', [StudentAttendanceQrController::class, 'refresh'])
        ->whereNumber('registration')
        ->middleware('throttle:'.(int) config('attendance.qr_issue_per_minute', 10).',1')
        ->name('registrations.attendance-qr.refresh');

});
