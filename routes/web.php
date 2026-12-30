<?php

use App\Http\Controllers\CustomerpdfController;
use App\Http\Controllers\PaymentpdfController;
use App\Http\Middleware\VerifyUser;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Routing\Middleware\ValidateSignature;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => auth()->check() ? redirect('/admin') : view('site.home'))->name('site.home');
Route::view('/privacy', 'site.privacy')->name('site.privacy');
Route::view('/terms', 'site.terms')->name('site.terms');

// Old address of the removed home panel.
Route::redirect('/home/{page?}', '/admin')->where('page', '.*');

Route::get('/{record}/view', [CustomerpdfController::class, 'view'])->name('CustomPackage.pdf.view')
    // Relative, so links survive http/https and domain changes; tracking parameters added by apps are ignored.
    ->middleware(ValidateSignature::relative(['fbclid', 'gclid', 'utm_source', 'utm_medium', 'utm_campaign']));

Route::get('/designs/{design}', [CustomerpdfController::class, 'preview'])->name('design.preview')->middleware(VerifyUser::class);

// The signed address is the proof here, so a page left open for days can still be accepted.
Route::post('/{record}/accept', [CustomerpdfController::class, 'accept'])->name('CustomPackage.accept')
    ->middleware([ValidateSignature::relative(), 'throttle:20,1'])->withoutMiddleware(ValidateCsrfToken::class);

Route::get('/{record}/voucher', [PaymentpdfController::class, 'view'])->name('voucher.pdf.voucher')->middleware(VerifyUser::class);
Route::get('/{record}/download', [PaymentpdfController::class, 'pdf'])->name('voucher.pdf.download')->middleware(VerifyUser::class);
