<?php

use App\Http\Controllers\SalesInvoicePrintController;
use Illuminate\Support\Facades\Route;



Route::middleware(['auth'])->group(function () {
    Route::get('/print/sales-invoice/{id}', SalesInvoicePrintController::class)->name('print.sales-invoice');
});

Route::get('/toggle-locale', function () {
    if (auth()->check()) {
        $user = auth()->user();
        $user->locale = $user->locale === 'ar' ? 'en' : 'ar';
        $user->save();
    } else {
        $locale = session()->get('locale', config('app.locale'));
        session()->put('locale', $locale === 'ar' ? 'en' : 'ar');
    }

    return redirect()->back();
})->name('toggle-locale');
