<?php

use Illuminate\Support\Facades\Route;
use Modules\Review\Http\Controllers\Frontend\ReviewController;

/**
 * Rotas do frontend do módulo Review
 * As rotas de admin virão na Fase 2
 */

Route::middleware('auth.customer')->group(function () {

    // Cria a avaliação do cliente
    Route::post('account/reviews', [ReviewController::class, 'store'])
        ->name('account.reviews.store');

    // Curte/Descurte a avaliação
    Route::post('account/reviews/{reviewId}/like', [ReviewController::class, 'like'])
        ->name('account.reviews.like');

});
