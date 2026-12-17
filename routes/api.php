<?php

use App\Enums\ApiAbility;
use App\Http\Controllers\Api\AtecoSearchController;
use App\Http\Controllers\Api\ContactCreateController;
use App\Http\Controllers\Api\ContactSearchController;
use App\Http\Controllers\Api\SalesInvoiceCreateController;
use App\Http\Controllers\Api\SelfInvoiceController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('/ateco/search', AtecoSearchController::class)
            ->middleware('ability:'.ApiAbility::AtecoRead->value);

        Route::get('/contacts/search', ContactSearchController::class)
            ->middleware('ability:'.ApiAbility::ContactsRead->value);
        Route::post('/contacts', [ContactCreateController::class, 'store'])
            ->middleware('ability:'.ApiAbility::ContactsWrite->value);

        Route::post('/sales-invoices', [SalesInvoiceCreateController::class, 'store'])
            ->middleware('ability:'.ApiAbility::SalesInvoicesWrite->value);

        Route::get('/self-invoices', [SelfInvoiceController::class, 'index'])
            ->middleware('ability:'.ApiAbility::SelfInvoicesRead->value);
        Route::get('/self-invoices/{id}', [SelfInvoiceController::class, 'show'])
            ->middleware('ability:'.ApiAbility::SelfInvoicesRead->value)
            ->whereNumber('id');
        Route::post('/self-invoices', [SelfInvoiceController::class, 'store'])
            ->middleware('ability:'.ApiAbility::SelfInvoicesWrite->value);
    });
});
