<?php

namespace App\Services\Analysis;

use App\ValueObjects\EngineEvaluation;

/**
 * Converts engine scores into winning chances (Lichess formula).
 *
 * wc = 2 / (1 + exp(-0.00368208 * cp)) - 1  -> range -1..1 (White's view)
 *
 * Mate scores map to +/-1. All helpers are pure and side-effect free.
 */
final class WinChance
{
    private const SLOPE = 0.00368208;

    public static function fromCentipawns(?int $cp): float
    {
        if ($cp === null) {
            return 0.0;
        }

        return 2 / (1 + exp(-self::SLOPE * $cp)) - 1;
    }

    public static function fromEvaluation(?int $cp, ?int $mate): float
    {
        if ($mate !== null) {
            return $mate > 0 ? 1.0 : -1.0;
        }

        return self::fromCentipawns($cp);
    }

    /**
     * Win chance in percent (0..100), White's view.
     */
    public static function toPercent(float $winChance): float
    {
        return 50.0 + 50.0 * $winChance;
    }

    /**
     * Loss of winning chances for the side that just moved (0..2).
     */
    public static function loss(EngineEvaluation $before, EngineEvaluation $after, string $sideToMove): float
    {
        $sign = $sideToMove === 'w' ? 1 : -1;

        $beforeForMover = $sign * $before->winChance();
        $afterForMover = $sign * $after->winChance();

        return max(0.0, $beforeForMover - $afterForMover);
    }
}
