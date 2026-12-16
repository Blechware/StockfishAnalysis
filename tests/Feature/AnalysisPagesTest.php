<?php

namespace Tests\Feature;

use App\Models\Analysis;
use App\Models\AnalysisPosition;
use App\Models\Game;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AnalysisPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_renders_with_depth_settings(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Home')
                ->where('depth.min', (int) config('chess.depth.min'))
                ->where('depth.max', (int) config('chess.depth.max'))
                ->has('depth.default')
                ->has('maxPgnBytes'));
    }

    public function test_analysis_page_receives_initial_props(): void
    {
        $game = Game::factory()->create(['white' => 'Carol', 'black' => 'Dave']);
        $analysis = Analysis::factory()->for($game)->create();

        $this->get(route('analysis.show', $analysis))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Analysis')
                ->where('analysis.id', $analysis->id)
                ->where('analysis.game.white', 'Carol')
                ->where('analysis.game.black', 'Dave')
                ->has('analysis.positions'));
    }

    public function test_polling_endpoint_returns_status_and_positions(): void
    {
        $game = Game::factory()->create();
        $analysis = Analysis::factory()->for($game)->create(['progress' => 50]);
        $this->position($analysis, 0, 'start');
        $this->position($analysis, 1, 'after');

        $this->getJson("/api/analyses/{$analysis->id}")
            ->assertOk()
            ->assertJsonPath('id', $analysis->id)
            ->assertJsonPath('status', 'queued')
            ->assertJsonPath('progress', 50)
            ->assertJsonCount(2, 'positions')
            ->assertJsonPath('positions.1.ply', 1)
            ->assertJsonPath('game.white', $game->white);
    }

    public function test_polling_endpoint_supports_after_ply(): void
    {
        $analysis = Analysis::factory()->create();
        $this->position($analysis, 0, 'start');
        $this->position($analysis, 1, 'after');

        $this->getJson("/api/analyses/{$analysis->id}?after_ply=0")
            ->assertOk()
            ->assertJsonCount(1, 'positions')
            ->assertJsonPath('positions.0.ply', 1);
    }

    public function test_unknown_analysis_returns_404(): void
    {
        $this->getJson('/api/analyses/00000000-0000-7000-8000-000000000000')->assertNotFound();
    }

    private function position(Analysis $analysis, int $ply, string $san): AnalysisPosition
    {
        return AnalysisPosition::create([
            'analysis_id' => $analysis->id,
            'ply' => $ply,
            'fen' => 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1',
            'move_san' => $ply === 0 ? null : $san,
            'move_uci' => $ply === 0 ? null : 'e2e4',
            'eval_cp' => 20,
            'win_chance' => 0.07,
        ]);
    }
}
