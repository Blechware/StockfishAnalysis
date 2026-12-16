<?php

namespace App\Services\Chess;

/**
 * Minimal, dependency free PGN reader. It extracts the metadata tags and the
 * main line of the first game; variations, comments and NAGs are dropped.
 * Move generation/validation is delegated to the chess rules library.
 */
final class PgnReader
{
    /**
     * @param  array<string, string>  $headers
     * @param  list<string>  $moves  SAN tokens in order.
     */
    private function __construct(
        private readonly array $headers,
        private readonly array $moves,
        private readonly ?string $result,
    ) {}

    public static function fromString(string $pgn): self
    {
        $pgn = str_replace(["\r\n", "\r"], "\n", ltrim($pgn, "\u{FEFF}"));
        $lines = explode("\n", $pgn);

        $headers = [];
        $movetextLines = [];
        $inHeaders = true;

        foreach ($lines as $line) {
            $trimmed = trim($line);

            if ($inHeaders) {
                if ($trimmed === '') {
                    // An empty line ends the tag section (if any tags were read).
                    if ($headers !== []) {
                        $inHeaders = false;
                    }

                    continue;
                }

                if (preg_match('/^\[(\w+)\s+"(.*)"\]$/', $trimmed, $m)) {
                    $headers[$m[1]] = $m[2];

                    continue;
                }

                // No tag section at all: the line is movetext.
                $inHeaders = false;
            }

            $movetextLines[] = $line;
        }

        $movetext = implode("\n", $movetextLines);
        [$moves, $result] = self::tokenize($movetext);

        return new self($headers, $moves, $result ?? ($headers['Result'] ?? null));
    }

    /**
     * @return array<string, string>
     */
    public function headers(): array
    {
        return $this->headers;
    }

    /**
     * @return list<string>
     */
    public function moves(): array
    {
        return $this->moves;
    }

    public function result(): ?string
    {
        return $this->result;
    }

    /**
     * Starting FEN for games that do not begin from the initial position.
     */
    public function startFen(): ?string
    {
        $fen = $this->headers['FEN'] ?? null;

        if ($fen === null || trim($fen) === '') {
            return null;
        }

        return trim($fen);
    }

    /**
     * @return array{0: list<string>, 1: ?string}
     */
    private static function tokenize(string $movetext): array
    {
        // Drop ; comments and % escape lines first.
        $movetext = preg_replace('/;[^\n]*/', '', $movetext) ?? $movetext;
        $movetext = preg_replace('/^\s*%.*$/m', '', $movetext) ?? $movetext;

        // Remove { } comments (may span lines) and ( ) variations (nested).
        $movetext = self::stripDelimited($movetext, '{', '}');
        $movetext = self::stripDelimited($movetext, '(', ')');

        // Remove NAGs ($1) and move numbers (1. / 1... / bare 1 followed by dots).
        $movetext = preg_replace('/\$\d+/', ' ', $movetext) ?? $movetext;
        $movetext = preg_replace('/\d+\.(\.\.)?/', ' ', $movetext) ?? $movetext;

        $moves = [];
        $result = null;

        foreach (preg_split('/\s+/', trim($movetext)) ?: [] as $token) {
            if ($token === '') {
                continue;
            }

            if (in_array($token, ['1-0', '0-1', '1/2-1/2', '*'], true)) {
                // The first game ends here; anything after it is a next game.
                $result = $token;
                break;
            }

            // Strip annotations (!, ?, !?, etc.) and en passant markers.
            $san = rtrim($token, '!?');
            $san = str_replace(['e.p.', 'e.p'], '', $san);
            $san = str_replace(['0-0-0', '0-0'], ['O-O-O', 'O-O'], $san);

            if ($san === '' || $san === '...') {
                continue;
            }

            $moves[] = $san;
        }

        return [$moves, $result];
    }

    private static function stripDelimited(string $text, string $open, string $close): string
    {
        $out = '';
        $depth = 0;
        $length = strlen($text);

        for ($i = 0; $i < $length; $i++) {
            $char = $text[$i];

            if ($char === $open) {
                $depth++;

                continue;
            }

            if ($char === $close) {
                $depth = max(0, $depth - 1);

                continue;
            }

            if ($depth === 0) {
                $out .= $char;
            }
        }

        return $out;
    }
}
