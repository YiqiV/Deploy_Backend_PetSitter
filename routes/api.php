<?php

use App\Http\Controllers\Api\AdminPaymentController;
use App\Http\Controllers\Api\AdminScheduleController;
use App\Http\Controllers\Api\AdminServiceController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\SitterAccountController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [RegisterController::class, 'register']);
Route::get('/services', [AdminServiceController::class, 'publicIndex']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);
    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/messages', [MessageController::class, 'index']);
    Route::post('/messages', [MessageController::class, 'store']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'owners']);
        Route::put('/admin/owners/{user}/status', [AdminUserController::class, 'updateOwnerStatus']);
        Route::get('/admin/sitters', [AdminUserController::class, 'sitters']);
        Route::post('/admin/sitters', [AdminUserController::class, 'storeSitter']);
        Route::put('/admin/sitters/{user}', [AdminUserController::class, 'updateSitter']);
        Route::delete('/admin/sitters/{user}', [AdminUserController::class, 'destroySitter']);

        Route::get('/admin/services', [AdminServiceController::class, 'index']);
        Route::post('/admin/services', [AdminServiceController::class, 'store']);
        Route::put('/admin/services/{service}', [AdminServiceController::class, 'update']);
        Route::delete('/admin/services/{service}', [AdminServiceController::class, 'destroy']);
        Route::get('/admin/payments', [AdminPaymentController::class, 'index']);
        Route::get('/admin/refunds', [RefundController::class, 'index']);
        Route::get('/admin/schedule', [AdminScheduleController::class, 'index']);
        Route::get('/admin/settings/house-capacity', [AdminScheduleController::class, 'capacity']);
        Route::put('/admin/settings/house-capacity', [AdminScheduleController::class, 'updateCapacity']);
        Route::get('/bookings', [BookingController::class, 'index']);
        Route::put('/bookings/{id}', [BookingController::class, 'update']);
        Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);
        Route::put('/refunds/{id}/approve', [RefundController::class, 'approve']);
        Route::put('/refunds/{id}/reject', [RefundController::class, 'reject']);
    });

    Route::middleware('role:pet_sitter')->group(function () {
        Route::get('/sitter/profile', [SitterAccountController::class, 'profile']);
        Route::get('/bookings/sitter', [BookingController::class, 'sitterBookings']);
        Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
        Route::put('/bookings/{id}/notes', [BookingController::class, 'updateNotes']);
    });

    Route::middleware('role:pet_owner')->group(function () {
        Route::get('/sitters/available', [BookingController::class, 'availableSitters']);
        Route::get('/bookings/owner', [BookingController::class, 'ownerBookings']);
        Route::post('/bookings/{id}/rating', [BookingController::class, 'rateSitter']);
        Route::post('/bookings', [BookingController::class, 'store']);
        Route::post('/bookings/{booking}/simulate-payment', [BookingController::class, 'simulatePayment']);
        Route::post('/refunds', [RefundController::class, 'store']);
        Route::get('/refunds', [RefundController::class, 'index']);
        Route::delete('/refunds/{id}', [RefundController::class, 'cancel']);
        Route::get('/pets', [PetController::class, 'index'])->name('api.pets.index');
        Route::post('/pets', [PetController::class, 'store'])->name('api.pets.store');
        Route::get('/pets/{pet}', [PetController::class, 'show'])->name('api.pets.show');
        Route::put('/pets/{pet}', [PetController::class, 'update'])->name('api.pets.update');
        Route::delete('/pets/{pet}', [PetController::class, 'destroy'])->name('api.pets.destroy');
    });

    Route::middleware('role:admin,pet_sitter,pet_owner')->group(function () {
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
    });
});
