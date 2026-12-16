<?php

namespace Tests\Feature;

use App\Contracts\EngineInterface;
use App\Enums\AnalysisStatus;
use App\Enums\MoveClassification;
use App\Jobs\AnalyzeGameJob;
use App\Models\Analysis;
use App\Models\AnalysisPosition;
use App\Models\Game;
use App\Services\Analysis\PositionAnalyzer;
use App\ValueObjects\EngineEvaluation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Fakes\FakeEngine;
use Tests\TestCase;

class AnalyzeGameJobTest extends TestCase
{
    use RefreshDatabase;

    private const PGN = '[Event "Job test"]'."\n\n".'1. e4 e5 2. Nf3 Nc6 1-0';

    public function test_job_analyzes_every_position_and_completes_the_analysis(): void
    {
        $engine = new FakeEngine([
            new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4', depth: 8),
            new EngineEvaluation(cp: 30, depth: 8),
            new EngineEvaluation(cp: 25, depth: 8),
            new EngineEvaluation(cp: -250, depth: 8),
            new EngineEvaluation(cp: -240, depth: 8),
        ]);

        $analysis = $this->analysis();

        $this->runJob($analysis, $engine);

        $analysis->refresh();

        $this->assertSame(AnalysisStatus::Completed, $analysis->status);
        $this->assertSame(100, $analysis->progress);
        $this->assertNotNull($analysis->finished_at);
        $this->assertCount(5, $analysis->positions);
        $this->assertTrue($engine->started);
        $this->assertTrue($engine->stopped);
        $this->assertCount(5, $engine->analyzedFens);

        $positions = $analysis->positions()->get()->keyBy('ply');
        $this->assertSame(MoveClassification::Best, $positions[1]->classification);
        $this->assertSame(MoveClassification::Blunder, $positions[3]->classification);
        $this->assertSame(20, $positions[0]->eval_cp);
        $this->assertNotNull($positions[0]->best_move_san);
        $this->assertNotNull($analysis->white_accuracy);
        $this->assertNotNull($analysis->black_accuracy);
        $this->assertLessThan($analysis->black_accuracy, $analysis->white_accuracy);
    }

    public function test_job_resumes_without_duplicating_positions(): void
    {
        $engine = new FakeEngine([
            new EngineEvaluation(cp: 10, depth: 8),
            new EngineEvaluation(cp: 10, depth: 8),
            new EngineEvaluation(cp: 10, depth: 8),
            new EngineEvaluation(cp: 10, depth: 8),
        ]);

        $analysis = $this->analysis();

        // Simulate an earlier interrupted run: ply 0 is already evaluated.
        AnalysisPosition::create([
            'analysis_id' => $analysis->id,
            'ply' => 0,
            'fen' => 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1',
            'eval_cp' => 5,
            'depth_reached' => 8,
            'win_chance' => 0.02,
        ]);

        $this->runJob($analysis, $engine);

        $analysis->refresh();

        $this->assertSame(AnalysisStatus::Completed, $analysis->status);
        $this->assertCount(4, $engine->analyzedFens);
        $this->assertSame(5, $analysis->positions()->count());
        $this->assertSame(5, AnalysisPosition::query()->where('analysis_id', $analysis->id)->distinct('ply')->count('ply'));
    }

    public function test_great_move_is_detected_from_the_multipv_gap(): void
    {
        $engine = new FakeEngine([
            new EngineEvaluation(
                cp: 100,
                bestMoveUci: 'e2e4',
                depth: 8,
                alternatives: [new EngineEvaluation(cp: -100, depth: 8)],
            ),
            new EngineEvaluation(cp: 120, depth: 8),
        ]);

        $game = Game::factory()->create(['pgn' => '1. e4 e5 1-0']);
        $analysis = Analysis::factory()->for($game)->create(['depth' => 8]);

        $this->runJob($analysis, $engine);

        $positions = $analysis->refresh()->positions()->get()->keyBy('ply');
        $this->assertSame(MoveClassification::Great, $positions[1]->classification);

        // The alternative line is persisted for future features (e.g. UI).
        $this->assertSame(-100, $positions[0]->alternatives[0]['cp']);
    }

    public function test_brilliant_sacrifice_is_detected_from_the_pv(): void
    {
        $engine = new FakeEngine([
            new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4', depth: 8),
            new EngineEvaluation(cp: 20, depth: 8),
            new EngineEvaluation(cp: 20, bestMoveUci: 'g1f3', depth: 8),
            new EngineEvaluation(cp: 20, depth: 8),
            // Black just played Nc6; White's best line is Nxe5 followed by Nxe5.
            new EngineEvaluation(cp: 10, bestMoveUci: 'f3e5', pv: ['f3e5', 'c6e5'], depth: 8),
            new EngineEvaluation(cp: 500, depth: 8),
        ]);

        $game = Game::factory()->create(['pgn' => '1. e4 e5 2. Nf3 Nc6 3. Nxe5 1-0']);
        $analysis = Analysis::factory()->for($game)->create(['depth' => 8]);

        $this->runJob($analysis, $engine);

        $positions = $analysis->refresh()->positions()->get()->keyBy('ply');
        $this->assertSame(MoveClassification::Brilliant, $positions[5]->classification);
    }

    public function test_failed_job_marks_the_analysis_as_failed(): void
    {
        $analysis = $this->analysis();
        $job = new AnalyzeGameJob($analysis->id);

        $job->failed(new \RuntimeException('engine exploded'));

        $analysis->refresh();
        $this->assertSame(AnalysisStatus::Failed, $analysis->status);
        $this->assertSame('engine exploded', $analysis->error);
    }

    private function analysis(): Analysis
    {
        $game = Game::factory()->create(['pgn' => self::PGN]);

        return Analysis::factory()->for($game)->create(['depth' => 8]);
    }

    private function runJob(Analysis $analysis, FakeEngine $engine): void
    {
        $this->app->instance(EngineInterface::class, $engine);

        $job = new AnalyzeGameJob($analysis->id);
        $job->handle($this->app->make(PositionAnalyzer::class), $engine);
    }
}
