<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;

// Endpoint untuk Login
Route::post('/login', [AuthController::class, 'login']);

// Endpoint tes (bisa diakses kalau udah login)
Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');