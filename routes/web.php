<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\VerifyEmailController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventModuleController;
use App\Http\Controllers\EventSessionController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GuestCategoryController;
use App\Http\Controllers\LiveSessionController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\PublicRegistrationController;
use App\Http\Controllers\PublicTicketController;
use App\Http\Controllers\TicketTrackingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ScannerController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

require __DIR__ . '/__mobilecheck.php';

Route::get('/', [PublicController::class, 'home'])->name('home');

Route::get('browse', [PublicController::class, 'events'])->name('events.public');
Route::get('browse/{uuid}', [PublicController::class, 'eventDetail'])->name('events.public.show');

// The programme: day tabs, hall rows, and the bookable room in every slot.
Route::get('schedule', [PublicController::class, 'schedule'])->name('schedule');
Route::get('venues', [PublicController::class, 'venues'])->name('venues');
Route::get('modules/{slug}', [PublicController::class, 'moduleDetail'])->name('modules.show');

// Guest event checkout — no account required. Register with name/email/phone,
// pay, get the ticket emailed. No payment = no registration (complete or nothing).
Route::get('browse/{uuid}/register', [PublicRegistrationController::class, 'create'])->name('events.public.register');
Route::post('browse/{uuid}/register', [PublicRegistrationController::class, 'store'])
    ->middleware('throttle:60,1')
    ->name('events.public.register.store');
Route::post('browse/{uuid}/check-voucher', [PublicRegistrationController::class, 'checkVoucher'])
    ->middleware('throttle:30,1')
    ->name('events.public.check-voucher');
// Hands back the current session's CSRF token so a long-open form can
// refresh itself instead of failing with a 419.
Route::get('browse/{uuid}/csrf-token', [PublicRegistrationController::class, 'csrfToken'])
    ->middleware('throttle:60,1')
    ->name('events.public.csrf-token');

// Ticket tracking — find every ticket bought with a phone number.
Route::get('track-tickets', [TicketTrackingController::class, 'create'])->name('track-tickets');
Route::post('track-tickets', [TicketTrackingController::class, 'search'])
    ->middleware('throttle:10,1')
    ->name('track-tickets.search');

// Public ticket pages (downloads are short-lived signed URLs).
Route::get('tickets/success/{uuid}', [PublicTicketController::class, 'success'])->name('tickets.public.success');
Route::get('payment-failed', [PublicTicketController::class, 'failed'])->name('tickets.public.failed');
Route::get('track-tickets/download/{uuid}', [PublicTicketController::class, 'download'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('tickets.public.download');
Route::get('track-tickets/download-all', [PublicTicketController::class, 'downloadAll'])
    ->middleware(['signed', 'throttle:30,1'])
    ->name('tickets.public.download-all');

// Re-sending a ticket to the address it was booked with, from the tracking page.
// A ticket uuid is not a secret, so the URL is signed and throttled; without
// that anyone could turn the endpoint into a mail bomb for a customer's inbox.
// The throttle args are (maxAttempts, decayMinutes), so this is 5 emails a minute.
Route::post('track-tickets/email/{uuid}', [PublicTicketController::class, 'email'])
    ->middleware(['signed', 'throttle:5,1'])
    ->name('tickets.public.email');

// Payment (SSLCommerz) — public gateway round-trip. SSLCommerz posts the
// customer back to success/fail/cancel and notifies /payment/ipn
// server-to-server, with no browser involved.
Route::get('payment/initiate/{uuid}', [PaymentController::class, 'initiate'])
    ->middleware('throttle:60,1')
    ->name('payment.initiate');
Route::match(['get', 'post'], 'payment/success', [PaymentController::class, 'success'])
    ->middleware('throttle:60,1')
    ->name('payment.success');
Route::match(['get', 'post'], 'payment/fail', [PaymentController::class, 'fail'])
    ->middleware('throttle:60,1')
    ->name('payment.fail');
Route::match(['get', 'post'], 'payment/cancel', [PaymentController::class, 'cancel'])
    ->middleware('throttle:60,1')
    ->name('payment.cancel');
Route::post('payment/ipn', [PaymentController::class, 'ipn'])
    ->middleware('throttle:120,1')
    ->name('payment.ipn');

// Login stays reachable even when another account is signed in, so the
// staff login page always opens and account switching keeps working.
Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
Route::post('login', [AuthenticatedSessionController::class, 'store']);

Route::middleware('guest')->group(function () {
    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::get('verify-email/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'verified', 'is_active'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->whereNumber('id')
        ->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');

    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::resource('events', EventController::class)->parameters(['events' => 'uuid']);
    Route::post('events/{uuid}/publish', [EventController::class, 'publish'])->name('events.publish');
    Route::post('events/{uuid}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
    Route::post('events/{uuid}/duplicate', [EventController::class, 'duplicate'])->name('events.duplicate');
    Route::post('events/{uuid}/gallery', [EventController::class, 'uploadGallery'])->name('events.gallery.upload');
    Route::delete('events/{uuid}/gallery/{galleryId}', [EventController::class, 'deleteGalleryImage'])->name('events.gallery.destroy');
    Route::put('events/{uuid}/gallery/reorder', [EventController::class, 'reorderGallery'])->name('events.gallery.reorder');
    Route::post('events/{uuid}/ticket-template', [EventController::class, 'uploadTicketTemplate'])->name('events.ticket-template.upload');
    Route::delete('events/{uuid}/ticket-template', [EventController::class, 'deleteTicketTemplate'])->name('events.ticket-template.destroy');
    Route::post('events/{uuid}/qr-position', [EventController::class, 'updateQrPosition'])->name('events.qr-position.update');

    // The programme: modules (strands + their default pricing and seat limit),
    // then the schedule (every bookable room, its hall, price and capacity).
    Route::get('events/{uuid}/modules', [EventModuleController::class, 'index'])->name('events.modules.index');
    Route::post('events/{uuid}/modules', [EventModuleController::class, 'store'])->name('events.modules.store');
    Route::put('events/{uuid}/modules/reorder', [EventModuleController::class, 'reorder'])->name('events.modules.reorder');
    Route::put('events/{uuid}/modules/{module}', [EventModuleController::class, 'update'])->name('events.modules.update');
    Route::delete('events/{uuid}/modules/{module}', [EventModuleController::class, 'destroy'])->name('events.modules.destroy');

    Route::get('events/{uuid}/schedule', [EventSessionController::class, 'index'])->name('events.sessions.index');
    Route::post('events/{uuid}/schedule', [EventSessionController::class, 'store'])->name('events.sessions.store');
    Route::post('events/{uuid}/schedule/bulk', [EventSessionController::class, 'storeMany'])->name('events.sessions.store-many');
    Route::put('events/{uuid}/schedule/reorder', [EventSessionController::class, 'reorder'])->name('events.sessions.reorder');
    Route::put('events/{uuid}/schedule/{session}', [EventSessionController::class, 'update'])->name('events.sessions.update');
    Route::delete('events/{uuid}/schedule/{session}', [EventSessionController::class, 'destroy'])->name('events.sessions.destroy');

    // Halls are shared reference data — one room list serves every event. The
    // admin manager lives at /rooms because the public hall guide already owns
    // the /venues URL; both read the same `venues` table.
    Route::get('rooms', [VenueController::class, 'index'])->name('rooms.index');
    Route::get('rooms/create', [VenueController::class, 'create'])->name('rooms.create');
    Route::post('rooms', [VenueController::class, 'store'])->name('rooms.store');
    Route::put('rooms/reorder', [VenueController::class, 'reorder'])->name('rooms.reorder');
    Route::get('rooms/{venue}/edit', [VenueController::class, 'edit'])->name('rooms.edit');
    Route::put('rooms/{venue}', [VenueController::class, 'update'])->name('rooms.update');
    Route::delete('rooms/{venue}', [VenueController::class, 'destroy'])->name('rooms.destroy');

    Route::resource('customers', CustomerController::class)->parameters(['customers' => 'uuid']);

    Route::resource('guest-categories', GuestCategoryController::class)->except(['show']);

    Route::get('running-sessions', [LiveSessionController::class, 'index'])->name('running.index');
    Route::post('running-sessions/{session}/start', [LiveSessionController::class, 'start'])->name('running.start');
    Route::post('running-sessions/start-many', [LiveSessionController::class, 'startMany'])->name('running.start-many');
    Route::post('running-sessions/{session}/end', [LiveSessionController::class, 'end'])->name('running.end');

    Route::resource('vouchers', VoucherController::class)->except(['show']);
    Route::get('vouchers/{voucher}/emails', [VoucherController::class, 'emails'])->name('vouchers.emails');
    Route::post('vouchers/{voucher}/toggle', [VoucherController::class, 'toggle'])->name('vouchers.toggle');

    Route::middleware('role:super-admin,admin')->group(function () {
        Route::post('scanners/{scanner}', [ScannerController::class, 'update'])->name('scanners.update.post');
        Route::resource('scanners', ScannerController::class)->except(['show']);
        Route::post('scanners/{scanner}/toggle', [ScannerController::class, 'toggle'])->name('scanners.toggle');
    });

    Route::get('registrations', [RegistrationController::class, 'index'])->name('registrations.index');
    Route::get('registrations/create', [RegistrationController::class, 'create'])->name('registrations.create');
    Route::post('registrations', [RegistrationController::class, 'store'])->name('registrations.store');
    Route::get('registrations/{uuid}', [RegistrationController::class, 'show'])->name('registrations.show');
    Route::post('registrations/{uuid}/approve', [RegistrationController::class, 'approve'])->name('registrations.approve');
    Route::post('registrations/{uuid}/reject', [RegistrationController::class, 'reject'])->name('registrations.reject');
    Route::post('registrations/{uuid}/cancel', [RegistrationController::class, 'cancel'])->name('registrations.cancel');
    Route::get('registrations-import', [RegistrationController::class, 'importPage'])->name('registrations.import.page');
    Route::post('registrations-import', [RegistrationController::class, 'import'])->name('registrations.import');
    Route::get('registrations-export/csv', [RegistrationController::class, 'exportCsv'])->name('registrations.export.csv');
    Route::get('events/{eventUuid}/waiting-list', [RegistrationController::class, 'waitingList'])->name('registrations.waiting-list');
    Route::post('events/{eventUuid}/waiting-list/notify', [RegistrationController::class, 'notifyWaitingList'])->name('registrations.waiting-list.notify');

    Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('tickets/{uuid}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('tickets/{uuid}/download', [TicketController::class, 'downloadPdf'])->name('tickets.download');
    Route::get('tickets/{uuid}/print', [TicketController::class, 'printTicket'])->name('tickets.print');
    Route::post('tickets/{uuid}/email', [TicketController::class, 'sendEmail'])->name('tickets.email');
    Route::post('tickets/{uuid}/sms', [TicketController::class, 'sendSms'])->name('tickets.sms');
    Route::get('tickets/{uuid}/history', [TicketController::class, 'history'])->name('tickets.history');

    Route::get('check-in', [CheckInController::class, 'scanner'])->name('checkin.scanner');
    Route::post('check-in/scan', [CheckInController::class, 'scan'])->name('checkin.scan');
    Route::post('check-in/validate', [CheckInController::class, 'validateQr'])->name('checkin.validate');
    Route::get('check-in/history', [CheckInController::class, 'history'])->name('checkin.history');
    Route::get('check-in/attendance/{eventId}', [CheckInController::class, 'eventAttendance'])->name('checkin.attendance');
    Route::get('check-in/stats', [CheckInController::class, 'stats'])->name('checkin.stats');
    Route::post('check-in/sync', [CheckInController::class, 'batchSync'])->name('checkin.sync');
    Route::post('check-in/toggle-beep', [CheckInController::class, 'toggleBeep'])->name('checkin.toggle-beep');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/registration', [ReportController::class, 'registration'])->name('reports.registration');
    Route::get('reports/attendance', [ReportController::class, 'attendance'])->name('reports.attendance');
    Route::get('reports/scanner', [ReportController::class, 'scanner'])->name('reports.scanner');
    Route::get('reports/export/{type}/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('reports/export/{type}/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::post('reports/generate', [ReportController::class, 'generate'])->name('reports.generate');
    Route::get('reports/download/{report}', [ReportController::class, 'download'])->name('reports.download');
    Route::get('reports/analytics', [ReportController::class, 'analytics'])->name('reports.analytics');
});
