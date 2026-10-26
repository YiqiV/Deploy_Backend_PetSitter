<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'splash')->name('splash');
Route::view('/login', 'login')->name('login');
Route::view('/home', 'home')->name('home');
Route::view('/pets', 'pets')->name('pets');
Route::view('/my-booking', 'my-booking')->name('bookings');
Route::view('/messages', 'messages')->name('messages');
Route::view('/my-profile', 'my-profile')->name('profile');