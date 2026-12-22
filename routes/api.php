<?php

use App\Http\Controllers\Api\CommentController;
use App\Http\Controllers\Api\IntakeTicketController;
use App\Http\Controllers\Api\TicketController;
use App\Http\Controllers\Api\TokenController;
use Illuminate\Support\Facades\Route;

Route::post('/tokens', [TokenController::class, 'store'])->middleware('throttle:6,1');

Route::post('/intake/tickets', [IntakeTicketController::class, 'store'])
    ->middleware(['throttle:ticket-intake', 'intake.key'])
    ->name('api.intake.tickets.store');

Route::middleware(['auth:sanctum', 'throttle:helpdesk-api'])->name('api.')->group(function () {
    Route::delete('/tokens/current', [TokenController::class, 'destroy'])->name('tokens.destroy');

    Route::middleware('token.can:tickets:read')->group(function () {
        Route::get('tickets', [TicketController::class, 'index'])->name('tickets.index');
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
        Route::get('tickets/{ticket}/comments', [CommentController::class, 'index'])->name('tickets.comments.index');
    });

    Route::middleware('token.can:tickets:write')->group(function () {
        Route::post('tickets', [TicketController::class, 'store'])->name('tickets.store');
        Route::match(['put', 'patch'], 'tickets/{ticket}', [TicketController::class, 'update'])->name('tickets.update');
        Route::delete('tickets/{ticket}', [TicketController::class, 'destroy'])->name('tickets.destroy');
    });

    Route::middleware('token.can:comments:write')->group(function () {
        Route::post('tickets/{ticket}/comments', [CommentController::class, 'store'])->name('tickets.comments.store');
        Route::delete('comments/{comment}', [CommentController::class, 'destroy'])->name('comments.destroy');
    });
});