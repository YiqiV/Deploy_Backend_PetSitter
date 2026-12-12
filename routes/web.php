<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'splash')->name('splash');
Route::view('/login', 'login')->name('login');
Route::view('/register', 'register')->name('register');
Route::view('/home', 'home')->name('home');
Route::get('/pets', function () {
    return view('pets', ['pets' => collect()]);
})->name('pets');
Route::view('/pet-profile', 'pet-profile')->name('pet-profile');
Route::view('/find-sitter', 'find-sitter')->name('find-sitter');
Route::view('/my-booking', 'my-booking')->name('bookings');
Route::view('/messages', 'messages')->name('messages');
Route::view('/my-profile', 'my-profile')->name('profile');

