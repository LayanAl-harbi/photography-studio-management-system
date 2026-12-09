<?php
use App\Http\Controllers\BookingWebController;
use Illuminate\Support\Facades\Route;
Route::get('/', fn()=>redirect()->route('booking.packages'));
Route::get('/continue/home',[BookingWebController::class,'continueHome'])->name('booking.continue.home');
Route::get('/packages',[BookingWebController::class,'packages'])->name('booking.packages');
Route::get('/packages/{packageId}/availability',[BookingWebController::class,'slots'])->whereNumber('packageId')->name('booking.slots');
Route::post('/bookings',[BookingWebController::class,'create'])->name('booking.create');
Route::post('/logout',[BookingWebController::class,'logout'])->name('booking.logout');
Route::get('/lang/{locale}',function(string $locale){abort_unless(in_array($locale,['en','ar'],true),400);session(['locale'=>$locale]);return redirect()->back()->withCookie(cookie('atelier_locale',$locale,525600,'/',null,false,false,false,'Lax'));})->name('language.switch');
Route::post('/auth/handoff',[\App\Http\Controllers\AuthHandoffController::class,'receive'])->name('booking.auth.handoff');
