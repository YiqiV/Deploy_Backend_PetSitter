<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'splash')->name('home');
Route::view('/login', 'login')->name('login');