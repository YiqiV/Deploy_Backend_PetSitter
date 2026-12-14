<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PetController;
use App\Http\Controllers\Api\AdminUserController;
use App\Http\Controllers\Api\AdminServiceController;
use App\Http\Controllers\Api\RefundController;
use App\Http\Controllers\Api\SitterAccountController;

/*
|--------------------------------------------------------------------------
| ROUTE UMUM (Tidak butuh token)
|--------------------------------------------------------------------------
*/
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [RegisterController::class, 'register']);

/*
|--------------------------------------------------------------------------
| ROUTE TERPROTEKSI (Wajib bawa token / auth:sanctum)
|--------------------------------------------------------------------------
*/
Route::middleware('auth:sanctum')->group(function () {

    // User & Logout
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    // Profile (semua role)
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);

    // Dashboard (semua role)
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Pesan / Chat
    Route::get('/messages', [MessageController::class, 'index']);
    Route::post('/messages', [MessageController::class, 'store']);

    /*
    |--------------------------------------------------------------------------
    | ROUTE ROLE: ADMIN
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/users', [AdminUserController::class, 'owners']);
        Route::get('/admin/sitters', [AdminUserController::class, 'sitters']);
        Route::post('/admin/sitters', [AdminUserController::class, 'storeSitter']);
        Route::put('/admin/sitters/{user}', [AdminUserController::class, 'updateSitter']);

        Route::get('/admin/services', [AdminServiceController::class, 'index']);
        Route::post('/admin/services', [AdminServiceController::class, 'store']);

        Route::get('/bookings', [BookingController::class, 'index']);
        Route::put('/refunds/{id}/approve', [RefundController::class, 'approve']);
        Route::put('/refunds/{id}/reject', [RefundController::class, 'reject']);
    });

    /*
    |--------------------------------------------------------------------------
    | ROUTE ROLE: PET SITTER
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pet_sitter')->group(function () {
        Route::get('/sitter/profile', [SitterAccountController::class, 'profile']);
        Route::get('/bookings/sitter', [BookingController::class, 'sitterBookings']);
        Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
        Route::put('/bookings/{id}/notes', [BookingController::class, 'updateNotes']);
    });

    /*
    |--------------------------------------------------------------------------
    | ROUTE ROLE: PET OWNER
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:pet_owner')->group(function () {
        Route::get('/bookings/owner', [BookingController::class, 'ownerBookings']);
        Route::post('/bookings', [BookingController::class, 'store']);

        Route::post('/refunds', [RefundController::class, 'store']);
        Route::get('/refunds', [RefundController::class, 'index']);

        Route::get('/pets', [PetController::class, 'index'])->name('api.pets.index');
        Route::post('/pets', [PetController::class, 'store'])->name('api.pets.store');
        Route::get('/pets/{pet}', [PetController::class, 'show'])->name('api.pets.show');
        Route::delete('/pets/{pet}', [PetController::class, 'destroy'])->name('api.pets.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | ROUTE BERSAMA (Admin, Sitter, Owner)
    |--------------------------------------------------------------------------
    */
    Route::middleware('role:admin,pet_sitter,pet_owner')->group(function () {
        Route::get('/bookings/{id}', [BookingController::class, 'show']);
    });

    // Fallback agar route bookings (index, update, destroy) tetap tersedia untuk semua role
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::put('/bookings/{id}', [BookingController::class, 'update']);
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);
});