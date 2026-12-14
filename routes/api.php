<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\PetController;

// ROUTE UMUM
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [RegisterController::class, 'register']);

// ROUTE TERPROTEKSI
Route::middleware('auth:sanctum')->group(function () {

    Route::get('/messages', [MessageController::class, 'index']);
    Route::post('/messages', [MessageController::class, 'store']);

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

    Route::get('/dashboard', [DashboardController::class, 'index']);

    // --- FITUR BOOKING ---
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::get('/bookings/sitter', [BookingController::class, 'sitterBookings']);
    Route::get('/bookings/owner', [BookingController::class, 'ownerBookings']);
    
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::put('/bookings/{id}/status', [BookingController::class, 'updateStatus']);
    
    // --- TAMBAHKAN RUTE INI UNTUK CATATAN ---
    Route::put('/bookings/{id}/notes', [BookingController::class, 'updateNotes']);
    
    // Rute Standar
    Route::get('/bookings/{id}', [BookingController::class, 'show']);
    Route::put('/bookings/{id}', [BookingController::class, 'update']);
    Route::delete('/bookings/{id}', [BookingController::class, 'destroy']);
    // ---------------------

    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'update']);

    Route::post('/logout', function (Request $request) {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Logged out']);
    });
    
    Route::get('/pets', [PetController::class, 'index'])->name('api.pets.index');
    Route::post('/pets', [PetController::class, 'store'])->name('pets.store');
    Route::get('/pets/{pet}', [PetController::class, 'show'])->name('api.pets.show');
    Route::delete('/pets/{pet}', [PetController::class, 'destroy'])->name('pets.destroy');
});