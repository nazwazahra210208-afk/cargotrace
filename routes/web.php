<?php

use App\Http\Controllers\Admin\CarrierController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\ShipmentExceptionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

// ==========================================
// RUTE PUBLIK & BAHASA
// ==========================================
Route::get('/lang/{locale}', function (string $locale) {
    if (in_array($locale, ['id', 'en'], true)) {
        Session::put('locale', $locale);
    }

    return redirect()->back();
})->name('admin.lang');

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/', [AuthController::class, 'login']);
Route::get('/login', [AuthController::class, 'showLogin']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout']);

Route::get('/track', fn () => view('welcome'));
Route::post('/track/search', [ShipmentController::class, 'search']);
Route::get('/track/{shipmentNumber}', [ShipmentController::class, 'track'])->name('shipments.track');

// ==========================================
// RUTE YANG DILINDUNGI (Semua User Login)
// ==========================================
Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/shipments/detail/{id}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::post('/notifications/{id}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [DashboardController::class, 'markAllNotificationsRead'])->name('notifications.readAll');
});

// ==========================================
// RUTE OPERASIONAL (Operator & Admin)
// ==========================================
Route::middleware(['auth', 'role:operator,admin'])->group(function () {
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
    Route::post('/shipments/{id}/status', [ShipmentController::class, 'operatorUpdateStatus'])->name('operator.shipments.status');
    Route::post('/shipments/{id}/tracking-events', [ShipmentController::class, 'storeTrackingEvent'])->name('operator.shipments.events');
    Route::post('/shipments/{id}/exceptions', [ShipmentExceptionController::class, 'store'])->name('operator.shipments.exceptions');
    Route::patch('/exceptions/{id}/status', [ShipmentExceptionController::class, 'updateStatus'])->name('exceptions.status');
});

// ==========================================
// RUTE KHUSUS ADMINISTRATOR
// ==========================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');

    Route::resource('carriers', CarrierController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::resource('locations', LocationController::class)->only(['index', 'create', 'store', 'destroy']);
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'destroy']);

    Route::get('/shipments', [ShipmentController::class, 'adminIndex'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentController::class, 'adminCreate'])->name('shipments.create');
    Route::post('/shipments', [ShipmentController::class, 'adminStore'])->name('shipments.store');
    Route::get('/shipments/{id}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{id}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
    Route::put('/shipments/{id}', [ShipmentController::class, 'update'])->name('shipments.update');
    Route::delete('/shipments/{id}', [ShipmentController::class, 'destroy'])->name('shipments.destroy');
});
