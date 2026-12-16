<?php

namespace App\Services\Analysis;

use App\Contracts\ChessRulesInterface;
use App\Models\Opening;
use App\ValueObjects\DetectedOpening;
use App\ValueObjects\ParsedGame;

/**
 * Matches a game against the lichess-org/chess-openings dataset. Matching is
 * done on EPD position keys (transposition aware), keeping the deepest match.
 */
final class OpeningDetector
{
    public function __construct(private readonly ChessRulesInterface $rules) {}

    public function detect(ParsedGame $game): ?DetectedOpening
    {
        $openingsByEpd = [];

        foreach (Opening::query()->cursor() as $opening) {
            // First match wins for duplicate EPDs (transpositions).
            $openingsByEpd[$opening->epd] ??= ['eco' => $opening->eco, 'name' => $opening->name];
        }

        $epds = [];
        foreach ($game->positions as $position) {
            $epds[] = $this->rules->epd($position->fen);
        }

        return $this->match($epds, $openingsByEpd);
    }

    /**
     * Pure matching: the deepest position that is a known opening wins.
     *
     * @param  list<string>  $epdSequence  EPD per ply, starting with ply 0.
     * @param  array<string, array{eco: string, name: string}>  $openingsByEpd
     */
    public function match(array $epdSequence, array $openingsByEpd): ?DetectedOpening
    {
        $best = null;

        foreach ($epdSequence as $ply => $epd) {
            if (isset($openingsByEpd[$epd])) {
                $best = new DetectedOpening($openingsByEpd[$epd]['eco'], $openingsByEpd[$epd]['name'], $ply);
            }
        }

        return $best;
    }
}
