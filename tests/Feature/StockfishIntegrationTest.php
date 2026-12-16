<?php

namespace Tests\Feature;

use App\Exceptions\EngineException;
use App\Services\Engine\StockfishEngine;
use Tests\TestCase;

/**
 * Runs the real Stockfish binary when it is available; skipped otherwise.
 */
class StockfishIntegrationTest extends TestCase
{
    public function test_analyzes_the_start_position(): void
    {
        $binary = (string) config('chess.engine.binary');

        if (! is_executable($binary)) {
            $this->markTestSkipped('Stockfish binary not available at '.$binary);
        }

        $engine = StockfishEngine::fromConfig();

        try {
            $engine->start();
        } catch (EngineException $exception) {
            $this->markTestSkipped('Stockfish cannot run here: '.$exception->getMessage());
        }

        try {
            $evaluation = $engine->analyze('rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1', 6);
        } finally {
            $engine->stop();
        }

        $this->assertTrue($evaluation->hasScore());
        $this->assertNotNull($evaluation->bestMoveUci);
        $this->assertGreaterThan(0, $evaluation->depth);
    }

    public function test_multipv_returns_alternative_lines(): void
    {
        $binary = (string) config('chess.engine.binary');

        if (! is_executable($binary)) {
            $this->markTestSkipped('Stockfish binary not available at '.$binary);
        }

        $engine = new StockfishEngine(binary: $binary, multiPv: 3, positionTimeout: 30, pvLength: 4);

        try {
            $engine->start();
        } catch (EngineException $exception) {
            $this->markTestSkipped('Stockfish cannot run here: '.$exception->getMessage());
        }

        try {
            $evaluation = $engine->analyze('rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1', 6);
        } finally {
            $engine->stop();
        }

        $this->assertCount(2, $evaluation->alternatives);
        $this->assertNotSame($evaluation->bestMoveUci, $evaluation->alternatives[0]->pv[0] ?? null);
    }
}
