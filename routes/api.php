<?php

use App\Http\Controllers\Api\AnalysisController;
use App\Http\Controllers\Api\ChessComGamesController;
use Illuminate\Support\Facades\Route;

Route::get('/analyses/{analysis}', AnalysisController::class)
    ->middleware('throttle:analysis-poll')
    ->name('api.analyses.show');

Route::get('/chesscom/games', ChessComGamesController::class)
    ->middleware('throttle:chesscom')
    ->name('api.chesscom.games');
