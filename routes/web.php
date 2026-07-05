<?php

use App\Http\Controllers\AnimeController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AnimeController::class, 'index'])->name('home');
Route::get('/anime/{id}', [AnimeController::class, 'show'])->name('anime.show');
Route::get('/anime/{anime}/episode/{episode}', [AnimeController::class, 'episode'])->name('episode.show');
Route::get('/rankings', [AnimeController::class, 'rankings'])->name('rankings');
Route::get('/seasons', [AnimeController::class, 'seasons'])->name('seasons');
Route::get('/news', [AnimeController::class, 'news'])->name('news');
Route::get('/recommendations', [AnimeController::class, 'recommendations'])->name('recommendations');
Route::get('/search', [AnimeController::class, 'search'])->name('search');
Route::get('/api/resolve-stream', [AnimeController::class, 'resolveStream'])->name('stream.resolve');
