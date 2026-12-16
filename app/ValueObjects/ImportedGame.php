<?php

namespace App\ValueObjects;

use App\Services\Chess\PgnReader;

/**
 * A game as returned by a GameImporter, before it is parsed into positions.
 */
final readonly class ImportedGame
{
    /**
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public string $pgn,
        public string $source,
        public ?string $sourceId = null,
        public ?string $sourceUrl = null,
        public array $headers = [],
        public ?string $white = null,
        public ?string $black = null,
        public ?string $result = null,
        public ?\DateTimeInterface $playedAt = null,
    ) {}

    /**
     * Build from a PGN string and its headers, filling metadata from the tags.
     */
    public static function fromPgn(string $pgn, string $source, ?string $sourceId = null, ?string $sourceUrl = null): self
    {
        $reader = PgnReader::fromString($pgn);
        $headers = $reader->headers();

        $playedAt = null;
        $date = $headers['UTCDate'] ?? $headers['Date'] ?? null;
        if (is_string($date)) {
            $normalized = str_replace(['.', '?'], '-', $date);
            $timestamp = strtotime($normalized.' '.($headers['UTCTime'] ?? $headers['Time'] ?? '00:00:00'));
            if ($timestamp !== false) {
                $playedAt = new \DateTimeImmutable('@'.$timestamp);
            }
        }

        return new self(
            pgn: $pgn,
            source: $source,
            sourceId: $sourceId,
            sourceUrl: $sourceUrl,
            headers: $headers,
            white: $headers['White'] ?? null,
            black: $headers['Black'] ?? null,
            result: $headers['Result'] ?? null,
            playedAt: $playedAt,
        );
    }
}
