<?php

namespace App\Services\Import;

use App\Contracts\GameImporter;
use App\Exceptions\InvalidGameException;
use App\ValueObjects\ImportedGame;
use Illuminate\Support\Facades\Http;

/**
 * Imports Lichess games by URL. Only lichess.org is ever contacted, and the
 * game id is validated against a strict pattern first (no SSRF).
 */
final class LichessImporter implements GameImporter
{
    private const GAME_ID_PATTERN = '/^(?:\/game)?\/([A-Za-z0-9]{8})(?:\/|$)/';

    public function supports(string $input): bool
    {
        $host = $this->host(trim($input));

        return $host !== null
            && in_array($host, config('chess.import.allowed_hosts'), true)
            && $this->gameId(trim($input)) !== null;
    }

    public function import(string $input): ImportedGame
    {
        $url = trim($input);
        $gameId = $this->gameId($url);

        if ($gameId === null) {
            throw InvalidGameException::unsupportedSource($url);
        }

        $exportUrl = 'https://lichess.org/game/export/'.$gameId.'?clocks=false&evals=false&opening=true';

        $response = Http::withHeaders([
            'Accept' => 'application/x-chess-pgn',
            'User-Agent' => (string) config('chess.import.user_agent'),
        ])
            ->timeout((int) config('chess.import.http_timeout'))
            ->get($exportUrl);

        if ($response->status() === 404) {
            throw new InvalidGameException('Lichess game not found. Check the link and try again.');
        }

        if ($response->status() === 429) {
            throw new InvalidGameException('Lichess is rate limiting us. Please try again in a minute.');
        }

        if (! $response->successful()) {
            throw new InvalidGameException('Could not fetch the game from Lichess (HTTP '.$response->status().').');
        }

        $pgn = $response->body();
        $maxBytes = (int) config('chess.import.max_response_bytes');

        if (strlen($pgn) > $maxBytes) {
            throw InvalidGameException::tooLarge(strlen($pgn), $maxBytes);
        }

        if (! str_contains($pgn, '[') || ! str_contains($pgn, '1.')) {
            throw new InvalidGameException('Lichess did not return a PGN for this game.');
        }

        return ImportedGame::fromPgn(
            $pgn,
            'lichess',
            sourceId: $gameId,
            sourceUrl: 'https://lichess.org/'.$gameId,
        );
    }

    private function host(string $url): ?string
    {
        $host = parse_url($url, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }

    private function gameId(string $url): ?string
    {
        $host = $this->host($url);

        if ($host === null || ! in_array($host, config('chess.import.allowed_hosts'), true)) {
            return null;
        }

        $scheme = parse_url($url, PHP_URL_SCHEME);
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH) ?? '';

        if (preg_match(self::GAME_ID_PATTERN, $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }
}
