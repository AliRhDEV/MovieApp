<?php

use App\Http\Controllers\Api\V1\FeedController;
use App\Http\Controllers\Api\V1\ListController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MovieController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\WatchlistController;
use Illuminate\Support\Facades\Route;

/*
 * Public REST API v1 (S4-06). Every route needs a personal access token
 * («Authorization: Bearer ...»), works only for an unblocked member and allows
 * 60 requests a minute per token. Reading needs the «read» ability; changing
 * data needs «write». See docs/api.md.
 */
Route::prefix('v1')
    ->name('api.v1.')
    ->middleware(['auth:sanctum', 'api.not-blocked', 'throttle:api-token'])
    ->group(function () {
        Route::middleware('abilities:read')->group(function () {
            Route::get('/me', MeController::class)->name('me');

            Route::get('/movies', [MovieController::class, 'index'])->name('movies.index');
            Route::get('/movies/{tmdbId}', [MovieController::class, 'show'])
                ->whereNumber('tmdbId')->name('movies.show');
            Route::get('/movies/{tmdbId}/reviews', [ReviewController::class, 'forMovie'])
                ->whereNumber('tmdbId')->name('movies.reviews');

            Route::get('/me/watchlist', [WatchlistController::class, 'index'])->name('watchlist.index');
            Route::get('/me/reviews', [ReviewController::class, 'mine'])->name('reviews.mine');
            Route::get('/me/lists', ListController::class)->name('lists.index');
            Route::get('/me/feed', FeedController::class)->name('feed');
        });

        Route::middleware('abilities:write')->group(function () {
            Route::post('/me/watchlist', [WatchlistController::class, 'store'])->name('watchlist.store');
            Route::delete('/me/watchlist/{tmdbId}', [WatchlistController::class, 'destroy'])
                ->whereNumber('tmdbId')->name('watchlist.destroy');

            Route::post('/movies/{tmdbId}/reviews', [ReviewController::class, 'store'])
                ->whereNumber('tmdbId')->name('reviews.store');
            Route::put('/reviews/{review}', [ReviewController::class, 'update'])
                ->whereNumber('review')->name('reviews.update');
            Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])
                ->whereNumber('review')->name('reviews.destroy');
        });
    });
