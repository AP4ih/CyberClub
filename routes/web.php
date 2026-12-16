<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AdminStatisticsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// Let visitors inspect seat and time availability before signing in.
Route::get('/booking', [BookingController::class, 'create'])->name('booking.create');
Route::get('/booking/availability', [BookingController::class, 'availability'])->name('booking.availability');
Route::get('/booking/time-slots', [BookingController::class, 'timeSlots'])->name('booking.time-slots');

Route::middleware('auth')->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::patch('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
    Route::get('/notifications/{notification}/open', [NotificationController::class, 'open'])->name('notifications.open');
    Route::get('/account', [AccountController::class, 'index'])->name('account');
    Route::patch('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile.update');
    Route::get('/account/bookings/{booking}/print', [AccountController::class, 'printBooking'])->name('account.bookings.print');
    Route::patch('/account/bookings/{booking}/extend', [AccountController::class, 'extend'])->name('account.bookings.extend');
    Route::patch('/account/bookings/{booking}/reschedule', [AccountController::class, 'reschedule'])->name('account.bookings.reschedule');
    Route::get('/account/bookings/{booking}/repeat', [AccountController::class, 'repeat'])->name('account.bookings.repeat');
    Route::post('/booking', [BookingController::class, 'store'])->name('booking.store');
    Route::patch('/booking/{booking}/cancel', [BookingController::class, 'cancel'])->name('booking.cancel');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('dashboard');
    Route::get('/statistics', [AdminStatisticsController::class, 'index'])->name('statistics');
    Route::get('/statistics/export', [AdminStatisticsController::class, 'export'])->name('statistics.export');
    Route::get('/bookings', [AdminController::class, 'bookings'])->name('bookings');
    Route::post('/computers', [AdminController::class, 'storeComputer'])->name('computers.store');
    Route::patch('/computers/{computer}', [AdminController::class, 'updateComputer'])->name('computers.update');
    Route::delete('/computers/{computer}', [AdminController::class, 'destroyComputer'])->name('computers.destroy');
    Route::post('/tariffs', [AdminController::class, 'storeTariff'])->name('tariffs.store');
    Route::patch('/tariffs/{tariff}', [AdminController::class, 'updateTariff'])->name('tariffs.update');
    Route::delete('/tariffs/{tariff}', [AdminController::class, 'destroyTariff'])->name('tariffs.destroy');
    Route::patch('/bookings/{booking}', [AdminController::class, 'updateBooking'])->name('bookings.update');
});
