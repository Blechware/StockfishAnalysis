<?php

namespace App\Http\Controllers;

use App\Http\Resources\AnalysisResource;
use App\Models\Analysis;
use Inertia\Inertia;
use Inertia\Response;

class AnalysisController extends Controller
{
    public function __invoke(Analysis $analysis): Response
    {
        $analysis->load(['game', 'positions']);

        return Inertia::render('Analysis', [
            'analysis' => (new AnalysisResource($analysis))->resolve(),
        ]);
    }
}
