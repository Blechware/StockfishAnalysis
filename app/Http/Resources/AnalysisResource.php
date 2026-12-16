<?php

namespace App\Http\Resources;

use App\Models\Analysis;
use App\Models\AnalysisPosition;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnalysisResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Analysis $analysis */
        $analysis = $this->resource;

        return [
            'id' => $analysis->id,
            'status' => $analysis->status->value,
            'progress' => $analysis->progress,
            'depth' => $analysis->depth,
            'engine' => [
                'name' => $analysis->engine_name,
                'version' => $analysis->engine_version,
            ],
            'error' => $analysis->error,
            'accuracy' => [
                'white' => $analysis->white_accuracy,
                'black' => $analysis->black_accuracy,
            ],
            'started_at' => $analysis->started_at?->toIso8601String(),
            'finished_at' => $analysis->finished_at?->toIso8601String(),
            'game' => [
                'white' => $analysis->game->white,
                'black' => $analysis->game->black,
                'result' => $analysis->game->result,
                'source' => $analysis->game->source,
                'source_url' => $analysis->game->source_url,
                'opening' => [
                    'eco' => $analysis->game->opening_eco,
                    'name' => $analysis->game->opening_name,
                    'ply' => $analysis->game->opening_ply,
                ],
                'headers' => $analysis->game->headers ?? [],
            ],
            'positions' => $analysis->positions
                ->map(fn (AnalysisPosition $position) => [
                    'ply' => $position->ply,
                    'fen' => $position->fen,
                    'move_san' => $position->move_san,
                    'move_uci' => $position->move_uci,
                    'eval_cp' => $position->eval_cp,
                    'eval_mate' => $position->eval_mate,
                    'best_move_uci' => $position->best_move_uci,
                    'best_move_san' => $position->best_move_san,
                    'pv' => $position->pv ?? [],
                    'depth_reached' => $position->depth_reached,
                    'win_chance' => $position->win_chance,
                    'classification' => $position->classification?->value,
                ])
                ->values(),
        ];
    }
}
