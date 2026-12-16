<?php

namespace App\Services\Analysis;

use App\Enums\MoveClassification;
use App\ValueObjects\EngineEvaluation;

/**
 * Detects "special" moves on top of the loss based classification:
 *
 * - Brilliant: the best move gives up material on purpose but the position
 *   stays winning (sacrifice is computed by the caller from the PV).
 * - Great: the best move is clearly the only good move (large MultiPV gap).
 *
 * Pure and side-effect free (no engine, no database).
 */
final class SpecialMoveDetector
{
    public function __construct(
        private readonly float $greatGap = 0.15,
        private readonly int $brilliantSacrificeCp = 200,
        private readonly float $brilliantWinChance = 0.55,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            greatGap: (float) config('chess.classification.great.min_gap'),
            brilliantSacrificeCp: (int) config('chess.classification.brilliant.min_sacrifice_cp'),
            brilliantWinChance: (float) config('chess.classification.brilliant.min_win_chance_after'),
        );
    }

    /**
     * @param  list<EngineEvaluation>  $alternatives  MultiPV lines 2..n of the position before the move.
     * @param  int  $sacrificeCp  Material given up along the PV (centipawns, >= 0).
     */
    public function detect(
        ?EngineEvaluation $before,
        ?EngineEvaluation $after,
        ?string $playedUci,
        string $sideToMove,
        int $sacrificeCp = 0,
        array $alternatives = [],
    ): ?MoveClassification {
        if ($before === null || $after === null || $playedUci === null) {
            return null;
        }

        if (! $before->hasScore() || ! $after->hasScore() || $before->bestMoveUci !== $playedUci) {
            return null;
        }

        $sign = $sideToMove === 'w' ? 1 : -1;
        $winChanceAfter = $sign * $after->winChance();

        if ($sacrificeCp >= $this->brilliantSacrificeCp && $winChanceAfter >= $this->brilliantWinChance) {
            return MoveClassification::Brilliant;
        }

        $secondBest = $alternatives[0] ?? null;

        if ($secondBest !== null && $secondBest->hasScore()) {
            $bestWinChance = $sign * $before->winChance();
            $secondWinChance = $sign * $secondBest->winChance();

            if ($bestWinChance - $secondWinChance >= $this->greatGap) {
                return MoveClassification::Great;
            }
        }

        return null;
    }
}
