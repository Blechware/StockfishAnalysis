<?php

namespace App\Services\Engine;

/**
 * Pure parser for UCI `info` lines. Scores are returned from the point of
 * view of the side to move, exactly as the engine reports them; callers
 * normalize to White's perspective.
 */
final class UciParser
{
    /**
     * @return array{depth: int, multipv: int, cp: ?int, mate: ?int, pv: list<string>, bound: ?string}|null
     */
    public static function parseInfoLine(string $line): ?array
    {
        if (! str_starts_with($line, 'info ')) {
            return null;
        }

        $tokens = preg_split('/\s+/', trim($line)) ?: [];
        $depth = 0;
        $multipv = 1;
        $cp = null;
        $mate = null;
        $pv = [];
        $bound = null;

        $count = count($tokens);
        for ($i = 1; $i < $count; $i++) {
            switch ($tokens[$i]) {
                case 'depth':
                    $depth = (int) ($tokens[$i + 1] ?? 0);
                    $i++;
                    break;
                case 'multipv':
                    $multipv = (int) ($tokens[$i + 1] ?? 1);
                    $i++;
                    break;
                case 'score':
                    $type = $tokens[$i + 1] ?? null;
                    $value = (int) ($tokens[$i + 2] ?? 0);
                    if ($type === 'cp') {
                        $cp = $value;
                    } elseif ($type === 'mate') {
                        $mate = $value;
                    }
                    $i += 2;
                    break;
                case 'upperbound':
                case 'lowerbound':
                    $bound = $tokens[$i];
                    break;
                case 'pv':
                    $pv = array_slice($tokens, $i + 1);
                    $i = $count;
                    break;
            }
        }

        if ($cp === null && $mate === null) {
            return null;
        }

        return [
            'depth' => $depth,
            'multipv' => $multipv,
            'cp' => $cp,
            'mate' => $mate,
            'pv' => array_values($pv),
            'bound' => $bound,
        ];
    }

    /**
     * Parse `bestmove e2e4 ponder e7e5` into "e2e4" (null when there is none).
     */
    public static function parseBestMove(string $line): ?string
    {
        $tokens = preg_split('/\s+/', trim($line)) ?: [];

        if (($tokens[0] ?? null) !== 'bestmove') {
            return null;
        }

        $move = $tokens[1] ?? null;

        return $move === null || $move === '(none)' ? null : $move;
    }

    /**
     * Normalize an engine score to White's perspective.
     */
    public static function toWhitePerspective(?int $cp, ?int $mate, string $sideToMove): array
    {
        if ($sideToMove === 'w') {
            return [$cp, $mate];
        }

        return [
            $cp === null ? null : -$cp,
            $mate === null ? null : -$mate,
        ];
    }
}
