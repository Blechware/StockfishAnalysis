<?php

namespace App\Services\Import;

use App\Contracts\GameImporter;
use App\Exceptions\InvalidGameException;
use App\ValueObjects\ImportedGame;

/**
 * Picks the first importer that supports the input. Chess.com links are
 * explicitly rejected for now (the importer seam is ready for later).
 */
final class ImporterManager
{
    /**
     * @param  iterable<GameImporter>  $importers
     */
    public function __construct(private readonly iterable $importers) {}

    public function import(string $input): ImportedGame
    {
        $input = trim($input);

        foreach ($this->importers as $importer) {
            if ($importer->supports($input)) {
                return $importer->import($input);
            }
        }

        $host = parse_url($input, PHP_URL_HOST);
        if (is_string($host) && str_contains(strtolower($host), 'chess.com')) {
            throw new InvalidGameException(
                'Chess.com links are not supported yet. Please paste the PGN instead.'
            );
        }

        throw InvalidGameException::unsupportedSource($input);
    }
}
