<?php

namespace Tests\Unit;

use App\Services\Analysis\WinChance;
use PHPUnit\Framework\TestCase;

class WinChanceTest extends TestCase
{
    public function test_equal_position_is_zero(): void
    {
        $this->assertEqualsWithDelta(0.0, WinChance::fromCentipawns(0), 1e-9);
    }

    public function test_formula_matches_specification(): void
    {
        $this->assertEqualsWithDelta(2 / (1 + exp(-0.00368208 * 100)) - 1, WinChance::fromCentipawns(100), 1e-9);
    }

    public function test_positive_scores_favour_white_and_negative_black(): void
    {
        $this->assertGreaterThan(0, WinChance::fromCentipawns(150));
        $this->assertLessThan(0, WinChance::fromCentipawns(-150));
        $this->assertGreaterThan(WinChance::fromCentipawns(50), WinChance::fromCentipawns(150));
    }

    public function test_mate_maps_to_extremes(): void
    {
        $this->assertSame(1.0, WinChance::fromEvaluation(null, 3));
        $this->assertSame(-1.0, WinChance::fromEvaluation(null, -2));
    }

    public function test_percent_conversion(): void
    {
        $this->assertSame(50.0, WinChance::toPercent(0.0));
        $this->assertSame(100.0, WinChance::toPercent(1.0));
        $this->assertSame(0.0, WinChance::toPercent(-1.0));
    }
}
