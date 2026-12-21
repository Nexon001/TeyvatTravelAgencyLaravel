<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\BookingExportController;
use App\Http\Controllers\Admin\BookingPaymentController;
use App\Http\Controllers\Admin\CustomerProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartureController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\ItineraryController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingConfirmationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DemoPaymentController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MyBookingsController;
use App\Http\Controllers\NationController;
use App\Http\Controllers\PortalController;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Services\NationCatalog;
use Illuminate\Support\Facades\Route;

// CompanyProfile is the site's home page.
Route::get('/', HomeController::class)->name('home');

// One page per nation (/mondstadt, /liyue, ...). The list of nations comes from the catalog, so adding a
// nation to resources/data/nations.php is enough to give it a page.
foreach (app(NationCatalog::class)->slugs() as $slug) {
    Route::get('/'.$slug, [NationController::class, 'show'])->defaults('nation', $slug)->name($slug);
}

// Privacy Notice (NFR-03): linked from the consent checkbox on the forms.
Route::view('/privacy', 'Privacy')->name('privacy');

// Contact form on the home page (FR-30, FR-31). The honeypot and consent checks live in StoreInquiryRequest.
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

// Privacy Notice (NFR-03): linked from the consent checkbox on the forms.
Route::view('/privacy', 'Privacy')->name('privacy');

// Contact form on the home page (FR-30, FR-31). The honeypot and consent checks live in StoreInquiryRequest.
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

// Booking: pick a stay length, then a check-in date on the availability calendar.
Route::get('/book', [BookingController::class, 'create'])->name('booking');
Route::get('/book/departures/{itinerary}', [BookingController::class, 'departures'])->name('booking.departures')->middleware('throttle:60,1');
Route::get('/book/csrf', [BookingController::class, 'csrf'])->name('booking.csrf')->middleware('throttle:30,1');
Route::post('/book', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:6,1');

// The link in the confirmation email. Signed (cannot be changed or guessed) and limited in how often it can be tried.
// Opening it only shows the booking; the button on that page (the POST route) does the confirming.
Route::get('/book/confirm/{booking}', [BookingConfirmationController::class, 'show'])
    ->middleware(['signed', 'throttle:30,1'])->name('booking.confirm');
Route::post('/book/confirm/{booking}', [BookingConfirmationController::class, 'store'])
    ->middleware(['signed', 'throttle:10,1'])->name('booking.confirm.store');

// Accounts: one login form for travellers and administrators (FR-01, 03, 04, 32).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    // Two limits: this one per IP per minute, and LoginRequest's own lockouts per account and per IP.
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store')->middleware('throttle:10,1');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store')->middleware('throttle:10,1');

    // Password reset: ask for a link by email, then choose a new password on the page that link opens.
    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email')->middleware('throttle:5,1');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store')->middleware('throttle:10,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Confirming the email address of an account. Needed before "My bookings", so a booking can only ever be
// attached to someone who really owns the address it was made with.
Route::middleware('auth')->group(function () {
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:6,1')->name('verification.send');

    Route::middleware('verified')->group(function () {
        // Customer portal.
        Route::get('/dashboard', [PortalController::class, 'dashboard'])->name('portal.dashboard');
        Route::get('/dashboard/packages', [PortalController::class, 'packages'])->name('portal.packages');
        Route::get('/my-bookings/{booking}/invoice', [PortalController::class, 'invoice'])->name('portal.invoice');
        Route::get('/my-bookings/{booking}/passengers', [PortalController::class, 'passengers'])->name('portal.passengers');
        Route::put('/my-bookings/{booking}/passengers', [PortalController::class, 'updatePassengers'])
            ->middleware('throttle:20,1')->name('portal.passengers.update');
        Route::get('/my-bookings', [MyBookingsController::class, 'index'])->name('my-bookings');
        Route::post('/my-bookings/{booking}/cancel', [MyBookingsController::class, 'requestCancellation'])
            ->middleware('throttle:10,1')->name('my-bookings.cancel');
        Route::get('/my-bookings/{booking}/demo-payment', [DemoPaymentController::class, 'show'])->name('my-bookings.demo-payment');
        Route::post('/my-bookings/{booking}/demo-payment', [DemoPaymentController::class, 'store'])
            ->middleware('throttle:20,1')->name('my-bookings.demo-payment.store');
    });
});

// Admin area: must be logged in (auth), be an administrator (FR-33) and not be idle for too long (FR-35).
// no_store stops the browser's Back button from showing an admin page after logging out.
Route::middleware(['auth', EnsureUserIsAdmin::class, AdminIdleTimeout::class, 'cache.headers:no_store;private'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/customers/{user}/profile', [CustomerProfileController::class, 'edit'])->name('customers.profile');
        Route::put('/customers/{user}/profile', [CustomerProfileController::class, 'update'])->name('customers.profile.update');

        // Inquiry inbox: email a reply, or change an inquiry's status by hand (FR-43).
        Route::post('/inquiries/{inquiry}/reply', [InquiryController::class, 'reply'])
            ->middleware('throttle:20,1')->name('inquiries.reply');
        Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])
            ->middleware('throttle:60,1')->name('inquiries.status');

        // Bookings: one booking, and what the Director can do with it.
        Route::get('/booking-export', BookingExportController::class)->name('bookings.export');
        Route::get('/bookings/{booking}', [AdminBookingController::class, 'show'])->name('bookings.show');
        Route::get('/bookings/{booking}/checkout', [DemoPaymentController::class, 'showCheckout'])->name('bookings.checkout');
        Route::get('/bookings/{booking}/demo-payment', [DemoPaymentController::class, 'show'])->name('bookings.demo-payment');
        Route::middleware('throttle:60,1')->group(function () {
            Route::post('/bookings/{booking}/checkout', [DemoPaymentController::class, 'checkout'])->name('bookings.checkout.store');
            Route::post('/bookings/{booking}/demo-payment', [DemoPaymentController::class, 'store'])->name('bookings.demo-payment.store');
            Route::post('/bookings/{booking}/payment-link', [BookingPaymentController::class, 'create'])->name('bookings.payment-link');
            Route::post('/bookings/{booking}/payment-refresh', [BookingPaymentController::class, 'refresh'])->name('bookings.payment-refresh');
            Route::post('/bookings/{booking}/payment-record', [BookingPaymentController::class, 'record'])->name('bookings.payment-record');
            Route::post('/bookings/{booking}/quote', [BookingPaymentController::class, 'quote'])->name('bookings.quote');
            Route::post('/bookings/{booking}/confirm', [AdminBookingController::class, 'confirm'])->name('bookings.confirm');
            Route::post('/bookings/{booking}/approve-cancellation', [AdminBookingController::class, 'approveCancellation'])->name('bookings.approve-cancellation');
            Route::post('/bookings/{booking}/decline-cancellation', [AdminBookingController::class, 'declineCancellation'])->name('bookings.decline-cancellation');
            Route::post('/bookings/{booking}/cancel', [AdminBookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('/bookings/{booking}/reschedule', [AdminBookingController::class, 'reschedule'])->name('bookings.reschedule');
        });

        // Departures: scheduling them, and deciding what happens to one with too few travellers.
        Route::post('/departures', [DepartureController::class, 'store'])->middleware('throttle:60,1')->name('departures.store');
        Route::get('/departures/{departure}', [DepartureController::class, 'show'])->name('departures.show');
        Route::middleware('throttle:60,1')->group(function () {
            Route::patch('/departures/{departure}', [DepartureController::class, 'update'])->name('departures.update');
            Route::post('/departures/{departure}/close', [DepartureController::class, 'close'])->name('departures.close');
            Route::post('/departures/{departure}/reopen', [DepartureController::class, 'reopen'])->name('departures.reopen');
            Route::post('/departures/{departure}/cancel', [DepartureController::class, 'cancel'])->name('departures.cancel');
            Route::post('/departures/{departure}/move', [DepartureController::class, 'move'])->name('departures.move');
        });

        // Itineraries: adding and editing the travel packages.
        Route::get('/itineraries/create', [ItineraryController::class, 'create'])->name('itineraries.create');
        Route::get('/itineraries/{itinerary}/edit', [ItineraryController::class, 'edit'])->name('itineraries.edit');
        Route::middleware('throttle:30,1')->group(function () {
            Route::post('/itineraries', [ItineraryController::class, 'store'])->name('itineraries.store');
            Route::put('/itineraries/{itinerary}', [ItineraryController::class, 'update'])->name('itineraries.update');
            Route::delete('/itineraries/{itinerary}', [ItineraryController::class, 'destroy'])->name('itineraries.destroy');
            Route::post('/itineraries/{itinerary}/feature', [ItineraryController::class, 'feature'])->name('itineraries.feature');
        });
    });
