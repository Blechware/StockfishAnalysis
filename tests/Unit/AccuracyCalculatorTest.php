<?php

namespace Tests\Unit;

use App\Services\Analysis\AccuracyCalculator;
use App\ValueObjects\EngineEvaluation;
use PHPUnit\Framework\TestCase;

class AccuracyCalculatorTest extends TestCase
{
    public function test_no_moves_is_full_accuracy(): void
    {
        $this->assertSame(100.0, (new AccuracyCalculator)->fromLosses([]));
    }

    public function test_perfect_moves_are_full_accuracy(): void
    {
        $this->assertSame(100.0, (new AccuracyCalculator)->fromLosses([0.0, 0.0, 0.0]));
    }

    public function test_average_loss_in_win_percent_is_subtracted(): void
    {
        // Average loss 0.2 win chance = 10 win percent -> 90% accuracy.
        $this->assertSame(90.0, (new AccuracyCalculator)->fromLosses([0.1, 0.3]));
    }

    public function test_accuracy_is_clamped(): void
    {
        $this->assertSame(0.0, (new AccuracyCalculator)->fromLosses([2.0, 2.0]));
    }

    public function test_loss_helper(): void
    {
        $calculator = new AccuracyCalculator;

        // White drops from +100cp to 0.
        $loss = $calculator->loss(new EngineEvaluation(cp: 100), new EngineEvaluation(cp: 0), 'w');
        $this->assertGreaterThan(0.1, $loss);

        // Black's position improved although white's eval rose.
        $loss = $calculator->loss(new EngineEvaluation(cp: -100), new EngineEvaluation(cp: 0), 'b');
        $this->assertGreaterThan(0.1, $loss);

        // A move that improves the mover's position never has a negative loss.
        $loss = $calculator->loss(new EngineEvaluation(cp: 0), new EngineEvaluation(cp: 300), 'w');
        $this->assertSame(0.0, $loss);
    }
}
