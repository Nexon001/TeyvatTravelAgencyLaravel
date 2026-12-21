<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingConfirmationController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NationController;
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
Route::get('/book/availability', [BookingController::class, 'availability'])->name('booking.availability')->middleware('throttle:60,1');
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

// Admin area: must be logged in (auth), be an administrator (FR-33) and not be idle for too long (FR-35).
// no_store stops the browser's Back button from showing an admin page after logging out.
Route::middleware(['auth', EnsureUserIsAdmin::class, AdminIdleTimeout::class, 'cache.headers:no_store;private'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Inquiry inbox: email a reply, or change an inquiry's status by hand (FR-43).
        Route::post('/inquiries/{inquiry}/reply', [InquiryController::class, 'reply'])
            ->middleware('throttle:20,1')->name('inquiries.reply');
        Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])
            ->middleware('throttle:60,1')->name('inquiries.status');
    });
