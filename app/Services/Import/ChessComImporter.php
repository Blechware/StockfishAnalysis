<?php

namespace App\Services\Import;

use App\Contracts\GameImporter;
use App\Exceptions\InvalidGameException;
use App\ValueObjects\ImportedGame;

/**
 * Imports a Chess.com game chosen from the game list.
 *
 * The official API has no single-game endpoint, so the frontend hands back a
 * reference of the form "chesscom:{username}:{gameId}". The client re-fetches
 * the (cached) monthly archive and finds the game by id.
 */
final class ChessComImporter implements GameImporter
{
    public const PREFIX = 'chesscom:';

    public function __construct(private readonly ChessComClient $client) {}

    public function supports(string $input): bool
    {
        return str_starts_with(trim($input), self::PREFIX);
    }

    public function import(string $input): ImportedGame
    {
        $reference = substr(trim($input), strlen(self::PREFIX));
        $parts = explode(':', $reference);

        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            throw new InvalidGameException('Invalid Chess.com game reference.');
        }

        [$username, $gameId] = $parts;

        $game = $this->client->findGame($username, $gameId);

        return ImportedGame::fromPgn(
            $game['pgn'],
            'chesscom',
            sourceId: $game['id'],
            sourceUrl: $game['url'],
        );
    }
}
