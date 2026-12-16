<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AnalysisResource;
use App\Models\Analysis;
use Illuminate\Http\Request;

class AnalysisController extends Controller
{
    public function __invoke(Request $request, Analysis $analysis): AnalysisResource
    {
        $request->validate([
            'after_ply' => ['nullable', 'integer', 'min:0'],
        ]);

        $afterPly = $request->filled('after_ply') ? $request->integer('after_ply') : null;

        $analysis->load([
            'game',
            'positions' => fn ($query) => $query->when(
                $afterPly !== null,
                fn ($q) => $q->where('ply', '>', $afterPly)
            ),
        ]);

        return new AnalysisResource($analysis);
    }
}
