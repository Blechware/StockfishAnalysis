<?php

namespace App\Services\Import;

use App\Exceptions\InvalidGameException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Client for the official Chess.com Published-Data API.
 *
 * The API is unauthenticated and read-only: games are exposed per player and
 * month, there is no single-game endpoint. Only https://api.chess.com/pub/ URLs
 * are ever requested (SSRF protection), including archive URLs that come back
 * from the API itself. Responses are cached because Chess.com refreshes its
 * data at most every 12-24 hours.
 */
final class ChessComClient
{
    private const USERNAME_PATTERN = '/^[A-Za-z0-9_-]{1,50}$/';

    private const MEMBER_HOSTS = ['chess.com', 'www.chess.com'];

    public const API_PREFIX = 'https://api.chess.com/pub/';

    /**
     * Accept a username or a chess.com/member/{username} link.
     *
     * @throws InvalidGameException
     */
    public function normalizeUsername(string $input): string
    {
        $input = trim($input);

        if ($input === '') {
            throw new InvalidGameException('Enter a Chess.com username or profile link.');
        }

        if (preg_match('#^https?://#i', $input) === 1) {
            $host = strtolower((string) parse_url($input, PHP_URL_HOST));

            if (! in_array($host, self::MEMBER_HOSTS, true)) {
                throw new InvalidGameException('Only chess.com links are supported.');
            }

            $path = (string) parse_url($input, PHP_URL_PATH);

            if (preg_match('#^/member/([^/]+)/?$#i', $path, $matches) !== 1) {
                throw new InvalidGameException('Expected a link like https://www.chess.com/member/username.');
            }

            $input = rawurldecode($matches[1]);
        }

        if (preg_match(self::USERNAME_PATTERN, $input) !== 1) {
            throw new InvalidGameException('Invalid Chess.com username.');
        }

        return $input;
    }

    /**
     * @return array{username: string, name: ?string, avatar: ?string, url: ?string}
     */
    public function profile(string $username): array
    {
        $data = $this->cachedJson($this->apiUrl('/player/'.rawurlencode($username)));

        return [
            'username' => is_string($data['username'] ?? null) ? $data['username'] : $username,
            'name' => is_string($data['name'] ?? null) ? $data['name'] : null,
            'avatar' => is_string($data['avatar'] ?? null) ? $data['avatar'] : null,
            'url' => is_string($data['url'] ?? null) ? $data['url'] : null,
        ];
    }

    /**
     * Finished standard-chess games of the most recent month(s), newest first.
     * Each entry contains the PGN; strip it before sending games to the browser.
     *
     * @return list<array{
     *     id: string,
     *     url: string,
     *     import_input: string,
     *     white: ?string,
     *     black: ?string,
     *     white_rating: ?int,
     *     black_rating: ?int,
     *     result: ?string,
     *     time_class: ?string,
     *     time_control: ?string,
     *     end_time: int,
     *     pgn: string
     * }>
     */
    public function recentGames(string $username, ?int $months = null): array
    {
        $username = $this->normalizeUsername($username);
        $months = max(1, $months ?? (int) config('chess.chesscom.months'));

        $games = [];

        foreach (array_slice($this->archives($username), -$months) as $archiveUrl) {
            $payload = $this->cachedJson($archiveUrl);
            $rawGames = $payload['games'] ?? [];

            if (! is_array($rawGames)) {
                continue;
            }

            foreach ($rawGames as $raw) {
                if (! is_array($raw)) {
                    continue;
                }

                // Only standard chess: variants use different rules.
                if (($raw['rules'] ?? 'chess') !== 'chess') {
                    continue;
                }

                $game = $this->normalizeGame($raw, $username);

                if ($game !== null) {
                    $games[] = $game;
                }
            }
        }

        usort($games, fn (array $a, array $b) => $b['end_time'] <=> $a['end_time']);

        return array_slice($games, 0, max(1, (int) config('chess.chesscom.max_games')));
    }

    /**
     * Find one game (with PGN) by id in the recent archives.
     *
     * @return array<string, mixed>
     *
     * @throws InvalidGameException
     */
    public function findGame(string $username, string $gameId): array
    {
        foreach ($this->recentGames($username) as $game) {
            if ($game['id'] === $gameId) {
                return $game;
            }
        }

        throw new InvalidGameException(
            'Game not found in the recent Chess.com archive. Use the Chess.com tab to pick a game from the list.'
        );
    }

    /**
     * @return list<string>
     */
    private function archives(string $username): array
    {
        $data = $this->cachedJson($this->apiUrl('/player/'.rawurlencode($username).'/games/archives'));
        $archives = $data['archives'] ?? [];

        if (! is_array($archives)) {
            throw new InvalidGameException('Unexpected response from Chess.com.');
        }

        // Never trust URLs from an external response: only api.chess.com.
        return array_values(array_filter(
            $archives,
            fn ($url) => is_string($url) && str_starts_with($url, self::API_PREFIX),
        ));
    }

    /**
     * @param  array<string, mixed>  $raw
     * @return array{id: string, url: string, import_input: string, white: ?string, black: ?string, white_rating: ?int, black_rating: ?int, result: ?string, time_class: ?string, time_control: ?string, end_time: int, pgn: string}|null
     */
    private function normalizeGame(array $raw, string $username): ?array
    {
        $url = is_string($raw['url'] ?? null) ? $raw['url'] : '';
        $pgn = is_string($raw['pgn'] ?? null) ? $raw['pgn'] : '';
        $id = $this->gameId($url);

        if ($id === null || $pgn === '') {
            return null;
        }

        $white = is_array($raw['white'] ?? null) ? $raw['white'] : [];
        $black = is_array($raw['black'] ?? null) ? $raw['black'] : [];

        return [
            'id' => $id,
            'url' => $url,
            'import_input' => 'chesscom:'.$username.':'.$id,
            'white' => is_string($white['username'] ?? null) ? $white['username'] : null,
            'black' => is_string($black['username'] ?? null) ? $black['username'] : null,
            'white_rating' => is_int($white['rating'] ?? null) ? $white['rating'] : null,
            'black_rating' => is_int($black['rating'] ?? null) ? $black['rating'] : null,
            'result' => $this->result($white, $black),
            'time_class' => is_string($raw['time_class'] ?? null) ? $raw['time_class'] : null,
            'time_control' => is_string($raw['time_control'] ?? null) ? $raw['time_control'] : null,
            'end_time' => is_numeric($raw['end_time'] ?? null) ? (int) $raw['end_time'] : 0,
            'pgn' => $pgn,
        ];
    }

    private function gameId(string $url): ?string
    {
        if (preg_match('#/game/(?:live|daily)/(\d+)#', $url, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('#/(\d+)$#', $url, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $white
     * @param  array<string, mixed>  $black
     */
    private function result(array $white, array $black): ?string
    {
        $whiteResult = $white['result'] ?? null;
        $blackResult = $black['result'] ?? null;

        if ($whiteResult === 'win') {
            return '1-0';
        }

        if ($blackResult === 'win') {
            return '0-1';
        }

        if (is_string($whiteResult) && is_string($blackResult)) {
            return '½-½';
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function cachedJson(string $url): array
    {
        $ttl = max(60, (int) config('chess.chesscom.cache_ttl'));

        /** @var array<string, mixed> $data */
        $data = Cache::remember(
            'chesscom:json:'.sha1($url),
            $ttl,
            fn (): array => $this->getJson($url),
        );

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function getJson(string $url): array
    {
        if (! str_starts_with($url, self::API_PREFIX)) {
            throw new InvalidGameException('Refusing to contact a non Chess.com host.');
        }

        $response = Http::withHeaders([
            'Accept' => 'application/json',
            'User-Agent' => (string) config('chess.import.user_agent'),
        ])
            ->timeout((int) config('chess.import.http_timeout'))
            ->get($url);

        if ($response->status() === 404) {
            throw new InvalidGameException('Chess.com player or game not found.');
        }

        if ($response->status() === 429) {
            throw new InvalidGameException('Chess.com is rate limiting us. Please try again shortly.');
        }

        if (! $response->successful()) {
            throw new InvalidGameException('Could not fetch data from Chess.com (HTTP '.$response->status().').');
        }

        $body = $response->body();
        $maxBytes = (int) config('chess.import.max_response_bytes');

        if (strlen($body) > $maxBytes) {
            throw InvalidGameException::tooLarge(strlen($body), $maxBytes);
        }

        $data = json_decode($body, true);

        if (! is_array($data)) {
            throw new InvalidGameException('Chess.com returned an unexpected response.');
        }

        return $data;
    }

    private function apiUrl(string $path): string
    {
        return rtrim((string) config('chess.chesscom.api_base'), '/').$path;
    }
}
