<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:6,1');

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::delete('/tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

    Route::apiResource('tickets', TicketController::class);

    Route::apiResource('tickets.comments', CommentController::class)
        ->shallow()
        ->only(['index', 'store', 'destroy']);
});