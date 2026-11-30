<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'home');
Route::view('/home', 'home');
Route::view('/cart', 'cart');
Route::view('/payment', 'payment');
Route::redirect('/dashboard', '/#insights');