<?php

use App\Http\Controllers\Api\AnalysisController;
use Illuminate\Support\Facades\Route;

Route::get('/analyses/{analysis}', AnalysisController::class)
    ->middleware('throttle:analysis-poll')
    ->name('api.analyses.show');
