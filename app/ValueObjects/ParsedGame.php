<?php

namespace App\ValueObjects;

/**
 * A validated game: headers plus every position from start to end.
 */
final readonly class ParsedGame
{
    /**
     * @param  array<string, string>  $headers
     * @param  list<PlyPosition>  $positions
     */
    public function __construct(
        public array $headers,
        public array $positions,
        public ?string $result = null,
    ) {}

    /**
     * @return list<PlyPosition>
     */
    public function moves(): array
    {
        return array_values(array_filter($this->positions, fn (PlyPosition $p) => ! $p->isStart()));
    }

    public function plyCount(): int
    {
        return count($this->positions) - 1;
    }

    public function positionAt(int $ply): ?PlyPosition
    {
        return $this->positions[$ply] ?? null;
    }

    public function white(): ?string
    {
        return $this->headers['White'] ?? null;
    }

    public function black(): ?string
    {
        return $this->headers['Black'] ?? null;
    }
}
