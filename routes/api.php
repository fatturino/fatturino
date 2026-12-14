<?php

use App\Enums\ApiAbility;
use App\Http\Controllers\Api\AtecoSearchController;
use App\Http\Controllers\Api\SalesInvoiceCreateController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/ateco/search', AtecoSearchController::class)
            ->middleware('ability:'.ApiAbility::AtecoRead->value);
        Route::post('/sales-invoices', [SalesInvoiceCreateController::class, 'store'])
            ->middleware('ability:'.ApiAbility::SalesInvoicesWrite->value);
    });
});
