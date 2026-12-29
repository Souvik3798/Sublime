<?php

use App\Http\Controllers\CustomerpdfController;
use App\Http\Controllers\PaymentpdfController;
use App\Http\Middleware\VerifyUser;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/home');
});

Route::get('/{record}/view', [CustomerpdfController::class, 'view'])->name('CustomPackage.pdf.view');

Route::get('/{record}/voucher', [PaymentpdfController::class, 'view'])->name('voucher.pdf.voucher')->middleware(VerifyUser::class);
Route::get('/{record}/download', [PaymentpdfController::class, 'pdf'])->name('voucher.pdf.download')->middleware(VerifyUser::class);
