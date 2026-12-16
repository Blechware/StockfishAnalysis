<?php

namespace App\Services\Analysis;

use App\ValueObjects\EngineEvaluation;

/**
 * Per-side accuracy from the average loss of winning chances.
 *
 * winPercent = 50 + 50 * wc  (0..100 per position)
 * accuracy   = clamp(100 - average(winPercentLoss), 0, 100)
 */
final class AccuracyCalculator
{
    /**
     * @param  list<float>  $losses  Win-chance losses (0..2) of one side.
     */
    public function fromLosses(array $losses): float
    {
        if ($losses === []) {
            return 100.0;
        }

        $averageLossPercent = array_sum($losses) / count($losses) * 50.0;

        return round(max(0.0, min(100.0, 100.0 - $averageLossPercent)), 1);
    }

    public function loss(EngineEvaluation $before, EngineEvaluation $after, string $sideToMove): float
    {
        return WinChance::loss($before, $after, $sideToMove);
    }
}
