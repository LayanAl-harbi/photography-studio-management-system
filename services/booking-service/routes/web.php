<?php
use App\Http\Controllers\BookingWebController;
use App\Http\Controllers\Web\AdminPageController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
Route::get('/', fn()=>redirect()->route('booking.packages'));
Route::get('/continue/home',[BookingWebController::class,'continueHome'])->name('booking.continue.home');
Route::get('/packages',[BookingWebController::class,'packages'])->name('booking.packages');
Route::get('/packages/{packageId}/availability',[BookingWebController::class,'slots'])->whereNumber('packageId')->name('booking.slots');
Route::post('/bookings',[BookingWebController::class,'create'])->name('booking.create');
Route::post('/logout',[BookingWebController::class,'logout'])->name('booking.logout');
Route::get('/lang/{locale}', function (Request $request, string $locale) {
    abort_unless(in_array($locale, ['en', 'ar'], true), 400);
    $request->session()->put('locale', $locale);
    return redirect()->back()->withCookie(cookie(
        'atelier_locale',
        $locale,
        60 * 24 * 365,
        '/',
        null,
        $request->isSecure(),
        true,
        false,
        'Lax',
    ));
})->name('language.switch');
Route::post('/auth/handoff',[\App\Http\Controllers\AuthHandoffController::class,'receive'])->name('booking.auth.handoff');
Route::middleware('web.guard:admin,photographer')->group(function () {
    Route::get('/schedule', [AdminPageController::class, 'schedule'])->name('schedule.index');
    Route::post('/schedule', [AdminPageController::class, 'storeSlot'])->name('schedule.store');
    Route::put('/schedule/{id}', [AdminPageController::class, 'updateSlot'])->whereNumber('id')->name('schedule.update');
});
Route::post('/schedule/{id}/delete', [AdminPageController::class, 'destroySlot'])
    ->whereNumber('id')->middleware('web.guard:admin,photographer')->name('schedule.destroy');

Route::middleware('web.guard:admin')->prefix('admin')->group(function () {
    Route::get('/availability', [AdminPageController::class, 'schedule'])->name('admin.availability');
    Route::get('/packages', [AdminPageController::class, 'packages'])->name('admin.packages');
    Route::post('/packages', [AdminPageController::class, 'storePackage'])->name('admin.packages.store');
    Route::put('/packages/{id}', [AdminPageController::class, 'updatePackage'])->whereNumber('id')->name('admin.packages.update');
    Route::post('/packages/{id}/toggle', [AdminPageController::class, 'togglePackage'])->whereNumber('id')->name('admin.packages.toggle');
    Route::delete('/packages/{id}', [AdminPageController::class, 'destroyPackage'])->whereNumber('id')->name('admin.packages.destroy');
    Route::get('/bookings', [AdminPageController::class, 'bookings'])->name('admin.bookings');
    Route::post('/bookings/{id}/status', [AdminPageController::class, 'updateBooking'])->whereNumber('id')->name('admin.bookings.status');
});
