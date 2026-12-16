<?php

namespace App\Exceptions;

use RuntimeException;

class EngineException extends RuntimeException
{
    public static function couldNotStart(string $binary): self
    {
        return new self(sprintf('Could not start the chess engine at "%s".', $binary));
    }

    public static function timedOut(int $seconds): self
    {
        return new self(sprintf('The chess engine did not answer within %d seconds.', $seconds));
    }

    public static function unexpectedOutput(string $output): self
    {
        return new self(sprintf('Unexpected chess engine output: %s', $output));
    }
}
