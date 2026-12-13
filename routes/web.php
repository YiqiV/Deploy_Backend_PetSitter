<?php

use Illuminate\Support\Facades\Route;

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
Route::view('/my-profile', 'my-profile')->name('profile');
Route::view('/sitter/dashboard', 'sitter.dashboard')->name('sitter.dashboard');

// RUTE ADMIN
Route::view('/admin/dashboard', 'admin.dashboard')->name('admin.dashboard');
Route::view('/admin/bookings', 'admin.dashboard')->name('admin.bookings');
Route::view('/admin/users', 'admin.dashboard')->name('admin.users');
Route::view('/admin/sitters', 'admin.dashboard')->name('admin.sitters');
Route::view('/admin/services', 'admin.dashboard')->name('admin.services');
Route::view('/admin/schedule', 'admin.dashboard')->name('admin.schedule');
Route::view('/admin/payments', 'admin.dashboard')->name('admin.payments');
Route::view('/admin/refunds', 'admin.dashboard')->name('admin.refunds');
Route::view('/admin/reports', 'admin.dashboard')->name('admin.reports');

// RUTE PET SITTER
Route::view('/sitter/dashboard', 'sitter.dashboard')->name('sitter.dashboard');
Route::view('/sitter/bookings', 'sitter.bookings')->name('sitter.bookings');
Route::view('/sitter/booking-detail', 'sitter.booking-detail')->name('sitter.booking-detail');
Route::view('/sitter/schedule', 'sitter.schedule')->name('sitter.schedule');
Route::view('/sitter/care-notes', 'sitter.care-notes')->name('sitter.care-notes');
Route::view('/sitter/messages', 'sitter.messages')->name('sitter.messages');
Route::view('/sitter/profile', 'sitter.profile')->name('sitter.profile');