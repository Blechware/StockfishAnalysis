<?php

namespace Tests\Unit;

use App\Enums\MoveClassification;
use App\Services\Analysis\MoveClassifier;
use App\ValueObjects\EngineEvaluation;
use PHPUnit\Framework\TestCase;

class MoveClassifierTest extends TestCase
{
    private function classifier(): MoveClassifier
    {
        return new MoveClassifier(inaccuracy: 0.10, mistake: 0.20, blunder: 0.30);
    }

    public function test_missing_data_is_not_classified(): void
    {
        $this->assertNull($this->classifier()->classify(null, new EngineEvaluation(cp: 0), 'e2e4', 'w'));
        $this->assertNull($this->classifier()->classify(new EngineEvaluation(cp: 0), null, 'e2e4', 'w'));
    }

    public function test_best_move_when_it_matches_engine_best(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 21);

        $this->assertSame(MoveClassification::Best, $this->classifier()->classify($before, $after, 'e2e4', 'w'));
    }

    public function test_good_move_for_small_loss(): void
    {
        $before = new EngineEvaluation(cp: 20, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 15);

        $this->assertSame(MoveClassification::Good, $this->classifier()->classify($before, $after, 'd2d4', 'w'));
    }

    public function test_inaccuracy_threshold(): void
    {
        // 100cp -> 0cp is a win chance loss of ~0.17 (inaccuracy, not mistake).
        $before = new EngineEvaluation(cp: 100, bestMoveUci: 'e2e4');
        $after = new EngineEvaluation(cp: 0);

        $this->assertSame(MoveClassification::Inaccuracy, $this->classifier()->classify($before, $after, 'd2d4', 'w'));
    }

    public function test_mistake_and_blunder_thresholds(): void
    {
        $this->assertSame(
            MoveClassification::Mistake,
            $this->classifier()->classify(new EngineEvaluation(cp: 200), new EngineEvaluation(cp: 40), 'a2a3', 'w'),
        );

        $this->assertSame(
            MoveClassification::Blunder,
            $this->classifier()->classify(new EngineEvaluation(cp: 300), new EngineEvaluation(cp: -400), 'a2a3', 'w'),
        );
    }

    public function test_loss_is_measured_from_the_mover_perspective(): void
    {
        // Black is winning (-300 for white) and throws it away (+300 for white).
        $before = new EngineEvaluation(cp: -300);
        $after = new EngineEvaluation(cp: 300);

        $this->assertSame(MoveClassification::Blunder, $this->classifier()->classify($before, $after, 'h7h6', 'b'));

        // Black improving its position is a good move.
        $before = new EngineEvaluation(cp: -50);
        $after = new EngineEvaluation(cp: -120);

        $this->assertNotSame(MoveClassification::Blunder, $this->classifier()->classify($before, $after, 'h7h6', 'b'));
    }

    public function test_missed_mate_is_a_blunder(): void
    {
        $before = new EngineEvaluation(mate: 2, bestMoveUci: 'd1h5');
        $after = new EngineEvaluation(cp: 200);

        $this->assertSame(MoveClassification::Blunder, $this->classifier()->classify($before, $after, 'a2a3', 'w'));
    }

    public function test_walking_into_mate_is_a_blunder(): void
    {
        $before = new EngineEvaluation(cp: 0);
        $after = new EngineEvaluation(mate: -3);

        $this->assertSame(MoveClassification::Blunder, $this->classifier()->classify($before, $after, 'h2h3', 'w'));
    }
}
