<?php

namespace App\Services\Import;

use App\Contracts\GameImporter;
use App\Exceptions\InvalidGameException;
use App\ValueObjects\ImportedGame;

/**
 * Handles pasted PGN. Any non-URL input is treated as PGN text.
 */
final class PgnImporter implements GameImporter
{
    public function supports(string $input): bool
    {
        return preg_match('#^\s*https?://#i', $input) !== 1;
    }

    public function import(string $input): ImportedGame
    {
        $pgn = trim($input);

        if ($pgn === '') {
            throw InvalidGameException::empty();
        }

        $maxBytes = (int) config('chess.import.max_pgn_bytes');
        if (strlen($pgn) > $maxBytes) {
            throw InvalidGameException::tooLarge(strlen($pgn), $maxBytes);
        }

        return ImportedGame::fromPgn($pgn, 'pgn');
    }
}
