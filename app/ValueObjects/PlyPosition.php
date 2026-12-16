<?php

namespace App\ValueObjects;

/**
 * One position of a game. Ply 0 is the start position; for ply > 0 the
 * move that led to the position is stored as SAN and UCI.
 */
final readonly class PlyPosition
{
    public function __construct(
        public int $ply,
        public string $fen,
        public ?string $moveSan = null,
        public ?string $moveUci = null,
    ) {}

    public function isStart(): bool
    {
        return $this->ply === 0;
    }

    /**
     * Side to move ("w" or "b") from the FEN.
     */
    public function sideToMove(): string
    {
        return explode(' ', $this->fen)[1] ?? 'w';
    }

    /**
     * 1-based move number of the position.
     */
    public function moveNumber(): int
    {
        return intdiv($this->ply, 2) + 1;
    }
}
