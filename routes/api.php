<?php

use App\Http\Controllers\Api\CoinController;
use Illuminate\Support\Facades\Route;

// Phase 9 — Internal REST API
// Rate-limited: 60 req/min per IP
Route::middleware(['throttle:60,1'])->prefix('coins')->group(function () {
    Route::get('/',           [CoinController::class, 'index'])->name('api.coins.index');
    Route::get('/{slug}',     [CoinController::class, 'show'])->name('api.coins.show');
    // Can start a paid AI call, hence its own, lower limit. What protects
    // the budget itself is config/ai.php.
    Route::get('/{slug}/explanation', [CoinController::class, 'explanation'])
        ->middleware('throttle:10,1,coin-explanation')
        ->name('api.coins.explanation');
});

Route::middleware(['throttle:60,1'])->group(function () {
    Route::get('/gainers',  [CoinController::class, 'gainers'])->name('api.gainers');
    Route::get('/losers',   [CoinController::class, 'losers'])->name('api.losers');
    Route::get('/trending', [CoinController::class, 'trending'])->name('api.trending');
    // For the search and the strip of coins of the homepage.
    Route::get('/tracked-coins', [CoinController::class, 'tracked'])->name('api.tracked');
});
