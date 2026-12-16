<?php

namespace App\Services\Analysis;

use App\Enums\MoveClassification;
use App\ValueObjects\EngineEvaluation;

/**
 * Pure, engine- and database-free move classification based on the loss of
 * winning chances (see WinChance).
 */
final class MoveClassifier
{
    public function __construct(
        private readonly float $inaccuracy = 0.10,
        private readonly float $mistake = 0.20,
        private readonly float $blunder = 0.30,
    ) {}

    public static function fromConfig(): self
    {
        $thresholds = config('chess.classification');

        return new self(
            (float) $thresholds['inaccuracy'],
            (float) $thresholds['mistake'],
            (float) $thresholds['blunder'],
        );
    }

    /**
     * @param  EngineEvaluation|null  $before  Evaluation of the position before the move.
     * @param  EngineEvaluation|null  $after  Evaluation of the position after the move.
     * @param  string|null  $playedUci  The move that was played.
     * @param  string  $sideToMove  Side that played the move ("w"/"b").
     */
    public function classify(
        ?EngineEvaluation $before,
        ?EngineEvaluation $after,
        ?string $playedUci,
        string $sideToMove,
    ): ?MoveClassification {
        if ($before === null || $after === null || ! $before->hasScore() || ! $after->hasScore()) {
            return null;
        }

        $loss = WinChance::loss($before, $after, $sideToMove);

        $sign = $sideToMove === 'w' ? 1 : -1;

        // Explicit mate handling: a missed forced mate is a blunder, walking
        // into a forced mate always is one.
        if ($before->mate !== null && $sign * $before->mate > 0) {
            $stillMating = $after->mate !== null && $sign * $after->mate > 0;

            if (! $stillMating) {
                $loss = max($loss, $this->blunder);
            }
        }

        if ($after->mate !== null && $sign * $after->mate < 0) {
            $loss = 2.0;
        }

        if ($playedUci !== null && $before->bestMoveUci === $playedUci && $loss < $this->inaccuracy) {
            return MoveClassification::Best;
        }

        return match (true) {
            $loss >= $this->blunder => MoveClassification::Blunder,
            $loss >= $this->mistake => MoveClassification::Mistake,
            $loss >= $this->inaccuracy => MoveClassification::Inaccuracy,
            default => MoveClassification::Good,
        };
    }
}
