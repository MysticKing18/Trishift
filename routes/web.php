<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\User\AssignmentController as UserAssignmentController;
use App\Http\Controllers\User\DashboardController as UserDashboardController;
use App\Http\Controllers\User\NotificationController as UserNotificationController;
use App\Http\Controllers\User\PaymentController as UserPaymentController;
use App\Http\Controllers\User\ProfileController as UserProfileController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'user.Homepage')->name('user.home');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::get('/sign-in', [AuthController::class, 'create'])->name('user.sign-in');
    Route::post('/sign-in', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.authenticate');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:owner,manager,admin'])->group(function () {
    Route::get('/', fn () => redirect()->route('admin.dashboard'));
    Route::get('/dashboard', [AdminController::class, 'index'])->name('dashboard');
    Route::post('/drivers', [AdminController::class, 'storeDriver'])->name('drivers.store');
    Route::patch('/drivers/{driver}', [AdminController::class, 'updateDriver'])->name('drivers.update');
    Route::patch('/drivers/{driver}/toggle-status', [AdminController::class, 'toggleDriverStatus'])->name('drivers.toggle-status');
    Route::patch('/drivers/{driver}/archive', [AdminController::class, 'archiveDriver'])->name('drivers.archive');
    Route::patch('/drivers/{driver}/restore', [AdminController::class, 'restoreDriver'])->name('drivers.restore');
    Route::post('/tricycles', [AdminController::class, 'storeUnit'])->name('tricycles.store');
    Route::patch('/tricycles/{tricycle}', [AdminController::class, 'updateUnit'])->name('tricycles.update');
    Route::patch('/tricycles/{tricycle}/archive', [AdminController::class, 'archiveUnit'])->name('tricycles.archive');
    Route::post('/assignments', [AdminController::class, 'storeAssignment'])->name('assignments.store');
    Route::post('/assignments/{assignment}/swap', [AdminController::class, 'swapAssignment'])->name('assignments.swap');
    Route::patch('/assignments/{assignment}/complete', [AdminController::class, 'completeAssignment'])->name('assignments.complete');
    Route::post('/payments', [AdminController::class, 'storePayment'])->name('payments.store');
    Route::post('/payments/{rentalPayment}/correct', [AdminController::class, 'correctPayment'])->name('payments.correct');
    Route::post('/maintenance', [AdminController::class, 'storeMaintenance'])->name('maintenance.store');
    Route::patch('/maintenance/{maintenanceRecord}/complete', [AdminController::class, 'completeMaintenance'])->name('maintenance.complete');
    Route::post('/imports', [AdminController::class, 'import'])->name('imports.store');
    Route::get('/exports/{type}', [AdminController::class, 'export'])->name('exports');
});

Route::middleware(['auth', 'role:driver'])->prefix('user')->name('user.')->group(function () {
    Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
    Route::get('/assignments', [UserAssignmentController::class, 'index'])->name('assignments');
    Route::get('/payments', [UserPaymentController::class, 'index'])->name('payments');
    Route::get('/notifications', [UserNotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read', [UserNotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/profile', [UserProfileController::class, 'index'])->name('profile');
    Route::patch('/profile', [UserProfileController::class, 'update'])->name('profile.update');
});
Route::get('/driver', fn () => redirect()->route('user.dashboard'))
    ->middleware(['auth', 'role:driver'])->name('driver.dashboard');
