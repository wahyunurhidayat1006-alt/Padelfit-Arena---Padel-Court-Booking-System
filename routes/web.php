<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\OwnerController;

/*
|--------------------------------------------------------------------------
| Web Routes - PADELFIT ARENA
|--------------------------------------------------------------------------
*/

// --- Public Routes ---
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/booking', [BookingController::class, 'index'])->name('booking.index');
Route::post('/booking/check-price', [BookingController::class, 'checkPrice'])->name('booking.check-price');
Route::post('/booking/store', [BookingController::class, 'store'])->name('booking.store');
Route::get('/invoice/view/{token}', [CustomerController::class, 'showPublicInvoice'])->name('invoices.public-show');
Route::post('/invoice/view/{token}/upload-proof', [CustomerController::class, 'uploadGuestProof'])
    ->name('invoices.guest-upload-proof');

// --- Authentication Routes ---
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout')
    ->middleware('auth');

// --- Customer Portal Routes ---
Route::middleware(['auth', 'role:customer,pelanggan,admin,owner'])->group(function () {

    Route::get('/dashboard', [CustomerController::class, 'index'])->name('dashboard');

    // Bookings
    Route::get('/customer/bookings', [CustomerController::class, 'bookings'])->name('customer.bookings.index');
    Route::get('/customer/bookings/{id}', [CustomerController::class, 'showBooking'])->name('customer.bookings.show');
    Route::post('/customer/bookings/{id}/upload-proof', [CustomerController::class, 'uploadProof'])->name('customer.bookings.upload-proof');
    Route::post('/customer/bookings/{id}/cancel', [CustomerController::class, 'requestCancel'])->name('customer.bookings.cancel');
    Route::post('/customer/bookings/{id}/reschedule', [CustomerController::class, 'requestReschedule'])->name('customer.bookings.reschedule');

    // Invoices
    Route::get('/customer/invoices', [CustomerController::class, 'invoices'])->name('customer.invoices.index');
    Route::get('/customer/invoices/{id}', [CustomerController::class, 'showInvoice'])->name('customer.invoices.show');

    // Notifications
    Route::get('/customer/notifications', [CustomerController::class, 'notifications'])->name('customer.notifications.index');

    // Reviews
    Route::get('/customer/reviews', [CustomerController::class, 'reviews'])->name('customer.reviews.index');
    Route::post('/customer/bookings/{id}/reviews', [CustomerController::class, 'storeReview'])->name('customer.reviews.store');

    // Profile
    Route::get('/customer/profile', [CustomerController::class, 'profile'])->name('customer.profile');
    Route::post('/customer/profile', [CustomerController::class, 'updateProfile'])->name('customer.profile.update');
    Route::post('/customer/profile/password', [CustomerController::class, 'updatePassword'])->name('customer.profile.password');
});

// --- Admin Operations Portal Routes ---
Route::middleware(['auth', 'role:admin,owner'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');

        // Bookings & Calendar
        Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings.index');
        Route::get('/bookings/{id}', [AdminController::class, 'showBooking'])->name('bookings.show');
        Route::get('/calendar', [AdminController::class, 'calendar'])->name('calendar');

        // Payments
        Route::get('/payments', [AdminController::class, 'payments'])->name('payments.index');
        Route::post('/payments/{id}/verify', [AdminController::class, 'verifyPayment'])->name('payments.verify');

        // Check-in & Completion
        Route::get('/checkin', [AdminController::class, 'checkinIndex'])->name('checkin.index');
        Route::post('/checkin', [AdminController::class, 'processCheckin'])->name('checkin.process');
        Route::post('/bookings/{id}/complete', [AdminController::class, 'processComplete'])->name('bookings.complete');

        // Reschedule & Cancellation Management
        Route::post('/reschedule/{id}', [AdminController::class, 'handleReschedule'])->name('reschedule.handle');
        Route::post('/cancellation/{id}', [AdminController::class, 'handleCancellation'])->name('cancellation.handle');

        // Masters Management
        Route::get('/customers', [AdminController::class, 'customers'])->name('customers.index');
        Route::get('/courts', [AdminController::class, 'courts'])->name('courts.index');
        Route::post('/courts/{id}', [AdminController::class, 'updateCourt'])->name('courts.update');
        Route::get('/services', [AdminController::class, 'services'])->name('services.index');
        Route::post('/services/{id}', [AdminController::class, 'updateService'])->name('services.update');
        Route::get('/promos', [AdminController::class, 'promos'])->name('promos.index');
        Route::post('/promos', [AdminController::class, 'storePromo'])->name('promos.store');
        Route::post('/promos/{id}/toggle', [AdminController::class, 'togglePromo'])->name('promos.toggle');

        // Content & Logs
        Route::get('/reviews', [AdminController::class, 'reviews'])->name('reviews.index');
        Route::post('/reviews/{id}/moderate', [AdminController::class, 'moderateReview'])->name('reviews.moderate');
        Route::get('/gallery', [AdminController::class, 'gallery'])->name('gallery.index');
        Route::post('/gallery', [AdminController::class, 'storeGallery'])->name('gallery.store');
        Route::get('/logs', [AdminController::class, 'logs'])->name('logs.index');
    });

// --- Owner Business Intelligence Portal Routes ---
Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {

        Route::get('/', [OwnerController::class, 'dashboard'])->name('dashboard');
        Route::get('/utilization', [OwnerController::class, 'utilization'])->name('utilization');
        Route::get('/expenses', [OwnerController::class, 'expenses'])->name('expenses.index');
        Route::post('/expenses', [OwnerController::class, 'storeExpense'])->name('expenses.store');
        Route::get('/reports', [OwnerController::class, 'reports'])->name('reports.index');
    });
