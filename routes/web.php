<?php

use App\Http\Controllers\AnalysisController;
use App\Http\Controllers\CreateAnalysisController;
use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::post('/analyses', CreateAnalysisController::class)
    ->middleware('throttle:analyses')
    ->name('analyses.store');

Route::get('/analysis/{analysis}', AnalysisController::class)->name('analysis.show');
