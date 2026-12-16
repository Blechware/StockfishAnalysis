<?php

namespace Tests\Unit;

use App\Enums\MoveClassification;
use App\Services\Analysis\SpecialMoveDetector;
use App\ValueObjects\EngineEvaluation;
use PHPUnit\Framework\TestCase;

class SpecialMoveDetectorTest extends TestCase
{
    private function detector(): SpecialMoveDetector
    {
        return new SpecialMoveDetector(greatGap: 0.15, brilliantSacrificeCp: 200, brilliantWinChance: 0.55);
    }

    public function test_requires_the_engine_best_move(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 30);

        $this->assertNull($this->detector()->detect($before, $after, 'd2d4', 'w', sacrificeCp: 300));
    }

    public function test_requires_complete_data(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');

        $this->assertNull($this->detector()->detect(null, new EngineEvaluation(cp: 0), 'e2e4', 'w'));
        $this->assertNull($this->detector()->detect($before, null, 'e2e4', 'w'));
        $this->assertNull($this->detector()->detect($before, new EngineEvaluation(cp: 0), null, 'w'));
    }

    public function test_brilliant_requires_a_sacrifice(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 500);

        $this->assertNull($this->detector()->detect($before, $after, 'e2e4', 'w', sacrificeCp: 0));
        $this->assertNull($this->detector()->detect($before, $after, 'e2e4', 'w', sacrificeCp: 199));
        $this->assertSame(
            MoveClassification::Brilliant,
            $this->detector()->detect($before, $after, 'e2e4', 'w', sacrificeCp: 200),
        );
    }

    public function test_brilliant_requires_a_good_position_afterwards(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: -500);

        $this->assertNull($this->detector()->detect($before, $after, 'e2e4', 'w', sacrificeCp: 300));
    }

    public function test_brilliant_works_for_black(): void
    {
        $before = new EngineEvaluation(cp: -20, bestMoveUci: 'e7e5');
        // White's eval is -500, so Black is winning.
        $after = new EngineEvaluation(cp: -500);

        $this->assertSame(
            MoveClassification::Brilliant,
            $this->detector()->detect($before, $after, 'e7e5', 'b', sacrificeCp: 300),
        );
    }

    public function test_brilliant_takes_precedence_over_great(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 500);
        $alternatives = [new EngineEvaluation(cp: -300)];

        $this->assertSame(
            MoveClassification::Brilliant,
            $this->detector()->detect($before, $after, 'e2e4', 'w', sacrificeCp: 300, alternatives: $alternatives),
        );
    }

    public function test_great_when_the_alternative_is_much_worse(): void
    {
        $before = new EngineEvaluation(cp: 100, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 120);
        $alternatives = [new EngineEvaluation(cp: -100)];

        $this->assertSame(
            MoveClassification::Great,
            $this->detector()->detect($before, $after, 'e2e4', 'w', alternatives: $alternatives),
        );
    }

    public function test_not_great_when_the_alternative_is_close(): void
    {
        $before = new EngineEvaluation(cp: 100, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 120);
        $alternatives = [new EngineEvaluation(cp: 80)];

        $this->assertNull($this->detector()->detect($before, $after, 'e2e4', 'w', alternatives: $alternatives));
    }

    public function test_no_great_without_alternative_lines(): void
    {
        $before = new EngineEvaluation(cp: 100, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 120);

        $this->assertNull($this->detector()->detect($before, $after, 'e2e4', 'w'));
    }

    public function test_great_for_black_uses_black_perspective(): void
    {
        // White is +100, Black's only move keeps White's eval low.
        $before = new EngineEvaluation(cp: 100, bestMoveUci: 'e7e5');
        $after = new EngineEvaluation(cp: 90);
        $alternatives = [new EngineEvaluation(cp: 400)];

        $this->assertSame(
            MoveClassification::Great,
            $this->detector()->detect($before, $after, 'e7e5', 'b', alternatives: $alternatives),
        );
    }

    public function test_mate_scores_are_handled(): void
    {
        $before = new EngineEvaluation(cp: 0, bestMoveUci: 'd1h5');
        $after = new EngineEvaluation(mate: 2);
        $alternatives = [new EngineEvaluation(mate: -1)];

        // Mate for the mover after the move, alternative walks into mate.
        $this->assertSame(
            MoveClassification::Great,
            $this->detector()->detect($before, $after, 'd1h5', 'w', alternatives: $alternatives),
        );
    }
}
