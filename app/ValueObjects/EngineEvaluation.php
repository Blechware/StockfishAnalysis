<?php

namespace App\ValueObjects;

use App\Services\Analysis\WinChance;

/**
 * Result of one engine search. Scores are always from White's perspective.
 */
final readonly class EngineEvaluation
{
    /**
     * @param  list<string>  $pv  Principal variation as UCI moves.
     * @param  list<EngineEvaluation>  $alternatives  MultiPV lines 2..n (same position, White's perspective).
     */
    public function __construct(
        public ?int $cp = null,
        public ?int $mate = null,
        public ?string $bestMoveUci = null,
        public array $pv = [],
        public int $depth = 0,
        public array $alternatives = [],
    ) {}

    public function hasScore(): bool
    {
        return $this->cp !== null || $this->mate !== null;
    }

    /**
     * Win chance in the range -1..1 from White's perspective.
     */
    public function winChance(): float
    {
        return WinChance::fromEvaluation($this->cp, $this->mate);
    }

    /**
     * Score formatted for humans ("+0.31", "-1.20", "#3", "-#2").
     */
    public function label(): string
    {
        if ($this->mate !== null) {
            return $this->mate > 0 ? '#'.$this->mate : '-#'.abs($this->mate);
        }

        if ($this->cp === null) {
            return '?';
        }

        return ($this->cp >= 0 ? '+' : '').number_format($this->cp / 100, 2, '.', '');
    }
}
