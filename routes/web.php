<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| ROUTE UMUM (Pet Owner & Public)
|--------------------------------------------------------------------------
*/
Route::view('/', 'splash')->name('splash');
Route::view('/login', 'login')->name('login');
Route::view('/register', 'register')->name('register');
Route::view('/home', 'home')->name('home');
Route::view('/notifications', 'notifications')->name('notifications');

Route::get('/pets', function () {
    return view('pets', ['pets' => collect()]);
})->name('pets');

Route::view('/pet-profile', 'pet-profile')->name('pet-profile');
Route::view('/find-sitter', 'find-sitter')->name('find-sitter');
Route::view('/my-booking', 'my-booking')->name('bookings');
Route::view('/messages', 'messages')->name('messages');
Route::view('/chat-room', 'chat-room')->name('chat-room');
Route::view('/payment', 'payment')->name('payment');
Route::view('/my-profile', 'my-profile')->name('profile');

/*
|--------------------------------------------------------------------------
| ROUTE ADMIN
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::view('/login', 'Admin.admin-login')->name('login');
    Route::view('/dashboard', 'Admin.admin-dashboard')->name('dashboard');
    Route::view('/bookings', 'Admin.admin-bookings')->name('bookings');
    Route::view('/users', 'Admin.admin-users')->name('users');
    Route::view('/sitters', 'Admin.admin-sitters')->name('sitters');
    Route::view('/services', 'Admin.admin-services')->name('services');
    Route::view('/schedule', 'Admin.admin-schedule')->name('schedule');
    Route::view('/payments', 'Admin.admin-payments')->name('payments');
    Route::view('/refunds', 'Admin.admin-refunds')->name('refunds');
    Route::view('/reports', 'Admin.admin-reports')->name('reports');
    Route::view('/settings', 'Admin.admin-settings')->name('settings');
    Route::view('/sitter-links', 'Admin.admin-sitter-links')->name('sitter-links');
});

/*
|--------------------------------------------------------------------------
| ROUTE PET SITTER
|--------------------------------------------------------------------------
*/
Route::prefix('sitter')->name('sitter.')->group(function () {
    Route::view('/dashboard', 'sitter.dashboard')->name('dashboard');
    Route::view('/bookings', 'sitter.bookings')->name('bookings');
    Route::view('/booking-detail', 'sitter.bookings')->name('booking-detail');
    Route::view('/schedule', 'sitter.schedule')->name('schedule');
    Route::view('/care-notes', 'sitter.care-notes')->name('care-notes');
    Route::view('/messages', 'sitter.messages')->name('messages');
    Route::view('/profile', 'sitter.profile')->name('profile');
});