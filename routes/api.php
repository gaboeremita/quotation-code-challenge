<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\QuotationController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:api')->group(function () {
    Route::post('/quotation', [QuotationController::class, 'store']);
    Route::get('/quotation/{id}', [QuotationController::class, 'show']);
});
