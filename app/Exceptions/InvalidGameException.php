<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Thrown when user supplied input cannot be turned into a playable game.
 */
class InvalidGameException extends RuntimeException
{
    public static function tooLarge(int $bytes, int $maxBytes): self
    {
        return new self(sprintf('The game is too large (%d bytes, maximum %d bytes).', $bytes, $maxBytes));
    }

    public static function illegalMove(int $ply, string $san): self
    {
        return new self(sprintf('Illegal move "%s" at ply %d.', $san, $ply));
    }

    public static function tooManyPlies(int $plies, int $maxPlies): self
    {
        return new self(sprintf('The game is too long (%d plies, maximum %d).', $plies, $maxPlies));
    }

    public static function empty(): self
    {
        return new self('No chess moves were found in the submitted game.');
    }

    public static function unsupportedSource(string $input): self
    {
        return new self(sprintf('Unsupported game input: %s', $input));
    }
}
