<?php

namespace App\Contracts;

use App\Exceptions\InvalidGameException;
use App\ValueObjects\ImportedGame;

/**
 * Fetches/parses a game from user input (URL or pasted PGN).
 */
interface GameImporter
{
    /**
     * Whether this importer can handle the given input.
     */
    public function supports(string $input): bool;

    /**
     * Import the game.
     *
     * @throws InvalidGameException
     */
    public function import(string $input): ImportedGame;
}
