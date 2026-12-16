<?php

namespace Database\Factories;

use App\Enums\AnalysisStatus;
use App\Models\Analysis;
use App\Models\Game;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Analysis>
 */
class AnalysisFactory extends Factory
{
    protected $model = Analysis::class;

    public function definition(): array
    {
        return [
            'game_id' => Game::factory(),
            'depth' => 12,
            'engine_name' => 'Stockfish',
            'engine_version' => 'test',
            'analysis_version' => (int) config('chess.analysis_version'),
            'settings' => ['threads' => 1, 'hash' => 16, 'multipv' => 1],
            'status' => AnalysisStatus::Queued,
            'progress' => 0,
            'error' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => [
            'status' => AnalysisStatus::Completed,
            'progress' => 100,
            'started_at' => now()->subMinute(),
            'finished_at' => now(),
        ]);
    }
}
