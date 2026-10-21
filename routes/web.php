<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MovieController;

// Original Laravel homepage
Route::get('/', function () {
    return view('welcome');
});

// Movie search and filtering
Route::get('/movies', [MovieController::class, 'index'])
    ->name('movies.index');

// Movie details
Route::get('/movies/{id}', [MovieController::class, 'show'])
    ->whereNumber('id')
    ->name('movies.show');
