<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::view('/', 'splash')->name('splash');
Route::view('/login', 'login')->name('login');
Route::view('/register', 'register')->name('register');
Route::view('/home', 'home')->name('home');

Route::get('/storage/{path}', function (string $path) {
    abort_if(str_contains($path, '..'), 404);
    abort_unless(Storage::disk('public')->exists($path), 404);

    return Storage::disk('public')->response($path);
})->where('path', '.*')->name('public.storage.fallback');
Route::view('/notifications', 'notifications')->name('notifications');

Route::get('/pets', function () {
    return view('pets', ['pets' => collect()]);
})->name('pets');

Route::view('/pet-profile', 'pet-profile')->name('pet-profile');
Route::view('/find-sitter', 'find-sitter')->name('find-sitter');
Route::view('/sitter-details', 'sitter-details')->name('sitter-details');
Route::view('/cctv', 'cctv')->name('cctv');
Route::view('/my-booking', 'my-booking')->name('bookings');
Route::view('/messages', 'messages')->name('messages');
Route::view('/chat-room', 'chat-room')->name('chat-room');
Route::view('/payment', 'payment')->name('payment');
Route::view('/my-profile', 'my-profile')->name('profile');

Route::redirect('/admin', '/admin/dashboard')->name('admin');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::view('/login', 'admin.admin-login')->name('login');
    Route::view('/dashboard', 'admin.admin-dashboard')->name('dashboard');
    Route::view('/bookings', 'admin.admin-bookings')->name('bookings');
    Route::view('/users', 'admin.admin-users')->name('users');
    Route::view('/sitters', 'admin.admin-sitters')->name('sitters');
    Route::view('/services', 'admin.admin-services')->name('services');
    Route::view('/schedule', 'admin.admin-schedule')->name('schedule');
    Route::view('/payments', 'admin.admin-payments')->name('payments');
    Route::view('/refunds', 'admin.admin-refunds')->name('refunds');
    Route::view('/reports', 'admin.admin-reports')->name('reports');
    Route::view('/settings', 'admin.admin-settings')->name('settings');
    Route::view('/sitter-links', 'admin.admin-sitter-links')->name('sitter-links');
});

Route::prefix('sitter')->name('sitter.')->group(function () {
    Route::view('/dashboard', 'sitter.dashboard')->name('dashboard');
    Route::view('/bookings', 'sitter.bookings')->name('bookings');
    Route::view('/booking-detail', 'sitter.booking-detail')->name('booking-detail');
    Route::view('/schedule', 'sitter.schedule')->name('schedule');
    Route::view('/care-notes', 'sitter.care-notes')->name('care-notes');
    Route::view('/messages', 'sitter.messages')->name('messages');
    Route::view('/profile', 'sitter.profile')->name('profile');
});
