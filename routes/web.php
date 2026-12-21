<?php

use App\Http\Controllers\Account\BookingController as AccountBookingController;
use App\Http\Controllers\Account\DashboardController as AccountDashboardController;
use App\Http\Controllers\Account\PackageController as CatalogController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\PassengerController;
use App\Http\Controllers\Admin\BookingQueueController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\InquiryController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\ContactController;
use App\Http\Middleware\AdminIdleTimeout;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsCustomer;
use Illuminate\Support\Facades\Route;

// CompanyProfile is now the site's home page.
Route::view('/', 'CompanyProfile')->name('home');

Route::view('/mondstadt', 'Mondstadt')->name('mondstadt');
Route::view('/liyue', 'Liyue')->name('liyue');
Route::view('/inazuma', 'Inazuma')->name('inazuma');
Route::view('/sumeru', 'Sumeru')->name('sumeru');
Route::view('/fontaine', 'Fontaine')->name('fontaine');
Route::view('/natlan', 'Natlan')->name('natlan');
Route::view('/snezhnaya', 'Snezhnaya')->name('snezhnaya');

// Privacy Notice (NFR-03): linked from the consent checkbox on the forms.
Route::view('/privacy', 'Privacy')->name('privacy');

// Contact form on the home page (FR-30, FR-31). The honeypot and consent checks live in StoreInquiryRequest.
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store')->middleware('throttle:5,1');

// Booking: pick a stay length, then a check-in date on the availability calendar.
Route::get('/book', [BookingController::class, 'create'])->name('booking');
Route::get('/book/availability', [BookingController::class, 'availability'])->name('booking.availability')->middleware('throttle:60,1');
Route::get('/book/csrf', [BookingController::class, 'csrf'])->name('booking.csrf')->middleware('throttle:30,1');
Route::post('/book', [BookingController::class, 'store'])->name('booking.store')->middleware('throttle:6,1');

// Accounts: one login form for travellers and administrators (FR-01, 03, 04, 32).
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store'])->name('register.store')->middleware('throttle:10,1');
});

Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

// Traveller dashboard: only for customer accounts (administrators are sent to /admin).
// no_store stops the browser's Back button from showing it after logging out.
Route::middleware(['auth', EnsureUserIsCustomer::class, 'cache.headers:no_store;private'])
    ->prefix('account')
    ->name('account.')
    ->group(function () {
        Route::get('/', [AccountDashboardController::class, 'index'])->name('dashboard');

        Route::get('/packages', [CatalogController::class, 'index'])->name('packages');
        Route::post('/packages/{id}', [CatalogController::class, 'store'])->whereNumber('id')->middleware('throttle:6,1')->name('packages.book');
        Route::get('/bookings/{booking}/passengers', [PassengerController::class, 'index'])->name('passengers');
        Route::post('/bookings/{booking}/passengers', [PassengerController::class, 'save'])->name('passengers.store');
        Route::put('/bookings/{booking}/passengers/{passenger}', [PassengerController::class, 'save'])->whereNumber('passenger')->name('passengers.update');

        // My bookings (FR-23) and cancelling one the desk has not confirmed yet (FR-24).
        Route::get('/bookings', [AccountBookingController::class, 'index'])->name('bookings');
        Route::get('/bookings/{reference}', [AccountBookingController::class, 'show'])->name('bookings.show');
        Route::post('/bookings/{reference}/cancel', [AccountBookingController::class, 'cancel'])
            ->middleware('throttle:10,1')->name('bookings.cancel');

        // Profile and password (FR-02).
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'updatePassword'])
            ->middleware('throttle:6,1')->name('profile.password');
    });

// Admin area: must be logged in (auth), be an administrator (FR-33) and not be idle for too long (FR-35).
// no_store stops the browser's Back button from showing an admin page after logging out.
Route::middleware(['auth', EnsureUserIsAdmin::class, AdminIdleTimeout::class, 'cache.headers:no_store;private'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('/packages', [PackageController::class, 'index'])->name('packages');
        Route::post('/packages', [PackageController::class, 'save'])->name('packages.store');
        Route::put('/packages/{id}', [PackageController::class, 'save'])->whereNumber('id')->name('packages.update');
        Route::delete('/packages/{id}', [PackageController::class, 'destroy'])->whereNumber('id')->name('packages.destroy');

        Route::get('/bookings/{booking}/passengers', [PassengerController::class, 'index'])->name('passengers');
        Route::post('/bookings/{booking}/passengers', [PassengerController::class, 'save'])->name('passengers.store');
        Route::put('/bookings/{booking}/passengers/{passenger}', [PassengerController::class, 'save'])->whereNumber('passenger')->name('passengers.update');
        Route::delete('/bookings/{booking}/passengers/{passenger}', [PassengerController::class, 'destroy'])->whereNumber('passenger')->name('passengers.destroy');

        // Director KPI overview and booking queue.
        Route::get('/bookings', [BookingQueueController::class, 'index'])->name('bookings');
        Route::patch('/bookings/{booking}', [BookingQueueController::class, 'update'])->name('bookings.update');

        // Inquiry inbox: email a reply, or change an inquiry's status by hand (FR-43).
        Route::post('/inquiries/{inquiry}/reply', [InquiryController::class, 'reply'])
            ->middleware('throttle:20,1')->name('inquiries.reply');
        Route::patch('/inquiries/{inquiry}/status', [InquiryController::class, 'updateStatus'])->name('inquiries.status');
    });
